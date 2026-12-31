<?php

namespace App\Services;

use App\Http\Controllers\SystemSettingsController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Builds and submits Remita payment-initialisation requests.
 *
 * The amount configured for a service is the base charge. When split payments
 * are enabled for that service, its service-specific surcharge is added to the
 * total and the surcharge is distributed across the configured beneficiaries.
 * The base charge remains with the primary beneficiary.
 */
class RemitaPaymentService
{
    /**
     * Create an invoice attempt before contacting Remita, then attach the RRR
     * to that same row. A timeout leaves a recoverable Processing row.
     */
    public static function createRecoverableInvoice(array $invoiceData, array $prepared, string $context): array
    {
        $invoiceData['base_amount'] = $prepared['base_amount'];
        $invoiceData['surcharge_amount'] = $prepared['surcharge_amount'];
        $invoiceData['split_enabled'] = !empty($prepared['split_enabled']) ? 1 : 0;
        $invoiceData['split_details'] = ($prepared['line_item_summary'] ?? []) !== []
            ? json_encode($prepared['line_item_summary'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
        $invoiceData['rrr'] = null;
        $invoiceData['status'] = 'Processing';
        $invoiceData['rrr_status'] = '01';
        $invoiceData['created_at'] = $invoiceData['created_at'] ?? now();
        $invoiceData['updated_at'] = now();
        if (Schema::hasColumn('invoices', 'payment_source') && !empty($prepared['payment_source'])) {
            $invoiceData['payment_source'] = (string) $prepared['payment_source'];
        }

        $existingQuery = DB::table('invoices')
            ->where('username', $invoiceData['username'] ?? null)
            ->where('description', $invoiceData['description'] ?? null)
            ->where('session', $invoiceData['session'] ?? null)
            ->where('amount', $invoiceData['amount'] ?? null)
            ->where('serviceTypeId', $invoiceData['serviceTypeId'] ?? null)
            ->where('email', $invoiceData['email'] ?? null)
            ->where('status', 'Processing')->whereNull('rrr')
            ->whereNotNull('orderId');
        if (Schema::hasColumn('invoices', 'payment_source') && !empty($prepared['payment_source'])) {
            $existingQuery->where('payment_source', (string) $prepared['payment_source']);
        }
        $existing = $existingQuery->orderByDesc('id')->first();
        if ($existing) {
            $profile = self::profileFromPrepared($prepared);
            $check = app(RemitaVerificationService::class)->verify(
                $existing, $profile['base_url'], $profile['merchant_id'], $profile['api_key']
            );
            if (!empty($check['rrr'])) {
                DB::table('invoices')->where('id', $existing->id)->update([
                    'rrr' => $check['rrr'], 'status' => 'Pending',
                    'rrr_status' => $check['status'] ?? '01', 'updated_at' => now(),
                ]);
                return ['success'=>true,'rrr'=>$check['rrr'],'invoice_id'=>$existing->id,'recovered'=>true];
            }
            return ['success'=>false,'message'=>'A previous payment request is still being checked. Please try again shortly; do not create another payment.','invoice_id'=>$existing->id,'ambiguous'=>true];
        }

        $attemptId = (int) DB::table('invoices')->insertGetId($invoiceData);
        try {
            $result = self::createReference($prepared, $context);
        } catch (\Throwable $exception) {
            Log::warning($context . ' reference request interrupted', ['invoice_id'=>$attemptId,'exception_type'=>get_class($exception)]);
            return ['success'=>false,'message'=>'Remita is still processing this request. Please try again shortly; do not create another payment.','invoice_id'=>$attemptId,'ambiguous'=>true];
        }

        // Remita rejects an order reference that it has seen before, even if
        // the original attempt is no longer present in our invoice table.
        // Retry once with a fresh, collision-resistant reference instead of
        // exposing the gateway's raw "Duplicate Order Ref" message to users.
        if (!$result['success'] && self::isDuplicateOrderResponse($result)) {
            $retryOrderId = self::generateOrderId();
            $retryPrepared = self::preparedWithOrderId($prepared, $retryOrderId);
            DB::table('invoices')->where('id', $attemptId)->update([
                'orderId' => $retryOrderId,
                'updated_at' => now(),
            ]);
            try {
                $result = self::createReference($retryPrepared, $context . ' retry');
                if ($result['success']) {
                    $prepared = $retryPrepared;
                }
            } catch (\Throwable $exception) {
                Log::warning($context . ' duplicate-order retry interrupted', [
                    'invoice_id' => $attemptId,
                    'exception_type' => get_class($exception),
                ]);
            }
        }
        if (!$result['success']) {
            $httpCode = (int) ($result['http_code'] ?? 0);
            $message = (string) ($result['message'] ?? '');
            $configurationFailure = $httpCode === 0
                && preg_match('/credentials|configured|incomplete|prepared/i', $message) === 1;
            $retryable = !$configurationFailure
                && ($httpCode === 0 || $httpCode >= 500 || $httpCode === 429);
            if (!$retryable) {
                DB::table('invoices')->where('id', $attemptId)->update([
                    'status' => 'Failed', 'rrr_status' => '99', 'updated_at' => now(),
                ]);
            }
            return array_merge($result, ['invoice_id'=>$attemptId,'ambiguous'=>$retryable]);
        }
        $rrr = (string) $result['rrr'];
        DB::transaction(function () use ($attemptId, $rrr, $prepared) {
            DB::table('invoices')->where('id',$attemptId)->update(['rrr'=>$rrr,'status'=>'Pending','updated_at'=>now()]);
            self::storeSplitItems($attemptId, $prepared['line_items'] ?? []);
        });
        return ['success'=>true,'rrr'=>$rrr,'invoice_id'=>$attemptId,'recovered'=>false];
    }

    /** Generate a unique order reference for this merchant profile. */
    public static function generateOrderId(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            // Timestamp + random suffix avoids the old narrow random range,
            // while remaining a numeric Remita order reference.
            $candidate = now()->format('ymdHis')
                . str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);
            if (!DB::table('invoices')->where('orderId', $candidate)->exists()) {
                return $candidate;
            }
        }

        return now()->format('ymdHis') . random_int(100, 999);
    }

    private static function isDuplicateOrderResponse(array $result): bool
    {
        $haystack = strtolower((string) ($result['message'] ?? '') . ' ' . json_encode($result['response'] ?? []));
        return preg_match('/duplicate\s+order|order\s*ref.*(used|exist|duplicate)|already\s+exist/', $haystack) === 1;
    }

    private static function preparedWithOrderId(array $prepared, string $orderId): array
    {
        $next = $prepared;
        $next['payload'] = array_merge((array) ($next['payload'] ?? []), ['orderId' => $orderId]);
        $profile = self::profileFromPrepared($next);
        $next['hash'] = hash('sha512',
            $profile['merchant_id']
            . ($next['service_type_id'] ?? $next['payload']['serviceTypeId'] ?? '')
            . $orderId
            . ($next['payload']['amount'] ?? self::formatKobo(self::toKobo($next['total_amount'] ?? 0)))
            . $profile['api_key']
        );
        return $next;
    }

    private static function storeSplitItems(int $invoiceId, array $items): void
    {
        if (!$items || !Schema::hasTable('invoice_split_items')) return;
        $rows=[];
        foreach ($items as $item) {
            $account=preg_replace('/\D+/', '', (string)($item['beneficiaryAccount']??''));
            $rows[]=['invoice_id'=>$invoiceId,'line_item_id'=>(string)($item['lineItemsId']??'beneficiary'),
                'beneficiary_name'=>(string)($item['beneficiaryName']??'Beneficiary'),
                'beneficiary_account'=>$account===''?null:str_repeat('*',max(0,strlen($account)-4)).substr($account,-4),
                'bank_code'=>(string)($item['bankCode']??''),'beneficiary_amount'=>(float)($item['beneficiaryAmount']??0),
                'is_primary'=>($item['lineItemsId']??'')==='beneficiary1'?1:0,'created_at'=>now(),'updated_at'=>now()];
        }
        DB::table('invoice_split_items')->insert($rows);
    }

    public static function prepare(
        string $serviceKey,
        $baseAmount,
        string $orderId,
        array $payer,
        string $description,
        array $customFields = [],
        ?array $primaryBeneficiaryOverride = null,
        ?array $remitaProfile = null,
        ?array $paymentConfigOverride = null
    ): array {
        $profile = self::normaliseProfile($remitaProfile);
        $isPgProfile = (string) ($profile['key'] ?? 'ug') === 'pg';
        if ($isPgProfile && (! is_array($paymentConfigOverride)
            || ! is_array($paymentConfigOverride['service'] ?? null)
            || ! is_array($paymentConfigOverride['split_settings'] ?? null))) {
            throw new \InvalidArgumentException('PG Remita payment settings are unavailable.');
        }
        $baseKobo = self::toKobo($baseAmount);
        if ($baseKobo < 0) {
            throw new \InvalidArgumentException('Payment amount cannot be negative.');
        }

        $serviceTypeId = trim((string) ($profile['service_type_id'] ?? ''));
        // PG payments must have their own service type. Do not use the UG
        // settings as a fallback when the selected profile is PG.
        if ($serviceTypeId === '' && ! $isPgProfile) {
            $serviceTypeId = SystemSettingsController::getRemitaServiceType($serviceKey, '');
        }
        if ($serviceTypeId === '') {
            throw new \InvalidArgumentException('No Remita service type is configured for this payment.');
        }

        if ($isPgProfile) {
            $service = $paymentConfigOverride['service'];
            $service['service_type_id'] = trim((string) ($service['service_type_id'] ?? ''));
            if ($service['service_type_id'] === '') {
                throw new \InvalidArgumentException('No PG Remita service type is configured for this payment.');
            }
            $serviceTypeId = $service['service_type_id'];
            $splitSettings = $paymentConfigOverride['split_settings'];
        } else {
            $catalog = SystemSettingsController::getRemitaServiceCatalog();
            $service = collect($catalog)->firstWhere('key', $serviceKey) ?: [];
            $splitSettings = SystemSettingsController::getRemitaSplitSettings();
        }
        if ($service !== [] && array_key_exists('active', $service) && !$service['active']) {
            throw new \InvalidArgumentException('This payment service is currently unavailable.');
        }
        $splitEnabled = (bool) ($splitSettings['enabled'] ?? false)
            && (bool) ($service['split_enabled'] ?? false);
        $surchargeKobo = $splitEnabled
            ? self::toKobo($service['surcharge'] ?? 0)
            : 0;

        $totalKobo = $baseKobo + $surchargeKobo;
        $payload = [
            'serviceTypeId' => (string) $serviceTypeId,
            'amount' => self::formatKobo($totalKobo),
            'orderId' => $orderId,
            'payerName' => self::cleanText($payer['name'] ?? 'STUDENT'),
            'payerEmail' => self::cleanText($payer['email'] ?? ''),
            'payerPhone' => self::cleanPhone($payer['phone'] ?? ''),
            'description' => self::cleanText($description),
        ];

        $lineItems = [];
        $hasPrimaryOverride = is_array($primaryBeneficiaryOverride)
            && trim((string) ($primaryBeneficiaryOverride['account_number'] ?? '')) !== ''
            && trim((string) ($primaryBeneficiaryOverride['bank_code'] ?? '')) !== '';

        if ($hasPrimaryOverride) {
            // Administrator-created invoices may route their primary share to
            // a different Remita-whitelisted account for this payment only.
            // Keep the configured secondary split beneficiaries where the
            // service supports splitting; otherwise send the complete amount
            // to the supplied primary account as one line item.
            if ($splitEnabled) {
                $beneficiaries = array_values($splitSettings['beneficiaries'] ?? []);
                $beneficiaries[0] = array_merge($beneficiaries[0] ?? [], [
                    'label' => $primaryBeneficiaryOverride['label'] ?? 'Primary account',
                    'account_number' => $primaryBeneficiaryOverride['account_number'],
                    'bank_code' => $primaryBeneficiaryOverride['bank_code'],
                ]);
                $lineItems = $surchargeKobo > 0
                    ? self::buildLineItems($baseKobo, $surchargeKobo, $beneficiaries)
                    : [[
                        'lineItemsId' => 'beneficiary1',
                        'beneficiaryName' => self::cleanText($primaryBeneficiaryOverride['label'] ?? 'Primary account'),
                        'beneficiaryAccount' => preg_replace('/\D+/', '', (string) $primaryBeneficiaryOverride['account_number']),
                        'bankCode' => preg_replace('/\D+/', '', (string) $primaryBeneficiaryOverride['bank_code']),
                        'beneficiaryAmount' => self::formatKobo($totalKobo),
                        'deductFeeFrom' => '1',
                    ]];
            } else {
                $lineItems = [[
                    'lineItemsId' => 'beneficiary1',
                    'beneficiaryName' => self::cleanText($primaryBeneficiaryOverride['label'] ?? 'Primary account'),
                    'beneficiaryAccount' => preg_replace('/\D+/', '', (string) $primaryBeneficiaryOverride['account_number']),
                    'bankCode' => preg_replace('/\D+/', '', (string) $primaryBeneficiaryOverride['bank_code']),
                    'beneficiaryAmount' => self::formatKobo($totalKobo),
                    'deductFeeFrom' => '1',
                ]];
            }
            $payload['lineItems'] = $lineItems;
        } elseif ($splitEnabled && $surchargeKobo > 0) {
            $lineItems = self::buildLineItems($baseKobo, $surchargeKobo, $splitSettings['beneficiaries'] ?? []);
            $payload['lineItems'] = $lineItems;
        }
        if ($customFields !== []) {
            $payload['customFields'] = array_values($customFields);
        }

        $merchantId = (string) $profile['merchant_id'];
        $apiKey = (string) $profile['api_key'];
        $amountForHash = self::formatKobo($totalKobo);
        $hash = hash('sha512', $merchantId . $serviceTypeId . $orderId . $amountForHash . $apiKey);

        return [
            'payload' => $payload,
            'hash' => $hash,
            'service_type_id' => (string) $serviceTypeId,
            'payment_source' => (string) $profile['key'],
            'remita_profile' => $profile,
            'base_amount' => self::fromKobo($baseKobo),
            'surcharge_amount' => self::fromKobo($surchargeKobo),
            'total_amount' => self::fromKobo($totalKobo),
            'split_enabled' => $lineItems !== [],
            'line_items' => $lineItems,
            'line_item_summary' => array_map(function (array $item): array {
                $account = (string) ($item['beneficiaryAccount'] ?? '');
                return array_merge($item, [
                    'beneficiaryAccount' => $account === '' ? '' : str_repeat('*', max(0, strlen($account) - 4)) . substr($account, -4),
                ]);
            }, $lineItems),
        ];
    }

    /**
     * Submit a prepared payment request and parse JSON/JSONP responses.
     */
    public static function createReference(array $prepared, string $context = 'UG Remita payment'): array
    {
        $profile = self::profileFromPrepared($prepared);
        $configuredBaseUrl = trim((string) $profile['base_url']);
        $merchantId = trim((string) $profile['merchant_id']);
        $apiKey = trim((string) $profile['api_key']);
        if ($merchantId === '' || $apiKey === '') {
            return [
                'success' => false,
                'message' => 'Remita credentials are not configured. Please contact the accounts office.',
                'http_code' => 0,
                'response' => [],
            ];
        }
        if (!filter_var($configuredBaseUrl, FILTER_VALIDATE_URL)
            || !in_array(strtolower((string) parse_url($configuredBaseUrl, PHP_URL_SCHEME)), ['https', 'http'], true)) {
            return [
                'success' => false,
                'message' => 'The Remita gateway URL is not configured correctly. Please contact the accounts office.',
                'http_code' => 0,
                'response' => [],
            ];
        }

        $baseUrl = rtrim($configuredBaseUrl, '/')
            . '/remita/exapp/api/v1/send/api/echannelsvc/merchant/api/paymentinit';
        $payload = $prepared['payload'] ?? [];
        $hash = (string) ($prepared['hash'] ?? '');
        if ($hash === '' || empty($payload['serviceTypeId']) || empty($payload['orderId']) || empty($payload['amount'])) {
            return [
                'success' => false,
                'message' => 'The payment request is incomplete. Please try again.',
                'http_code' => 0,
                'response' => [],
            ];
        }
        $encodedPayload = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($encodedPayload === false) {
            return [
                'success' => false,
                'message' => 'The payment request could not be prepared. Please try again.',
                'http_code' => 0,
                'response' => [],
            ];
        }
        $rawResponse = false;
        $curlError = null;
        $httpCode = 0;

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $curl = curl_init($baseUrl);
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 12,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $encodedPayload,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'Authorization: remitaConsumerKey=' . $merchantId . ',remitaConsumerToken=' . $hash,
                ],
            ]);
            $rawResponse = curl_exec($curl);
            $curlError = curl_error($curl) ?: null;
            $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            if ($rawResponse !== false && $httpCode >= 200 && $httpCode < 500 && $httpCode !== 429) {
                break;
            }
            if ($attempt < 3) {
                usleep($attempt * 500000);
            }
        }

        $rawBody = is_string($rawResponse) ? trim($rawResponse) : '';
        $decoded = self::decodeResponse($rawBody);
        $rrr = $decoded['RRR'] ?? $decoded['rrr'] ?? null;

        Log::info($context . ' generation', [
            'service_type_id' => $prepared['service_type_id'] ?? null,
            'order_id' => $payload['orderId'] ?? null,
            'amount' => $prepared['total_amount'] ?? null,
            'base_amount' => $prepared['base_amount'] ?? null,
            'surcharge_amount' => $prepared['surcharge_amount'] ?? null,
            'split_enabled' => $prepared['split_enabled'] ?? false,
            'http_status' => $httpCode,
            'curl_error' => $curlError,
            'gateway_status' => $decoded['status'] ?? null,
            'gateway_status_code' => $decoded['statuscode'] ?? null,
        ]);

        if (!$rrr) {
            $message = $decoded['responseMsg']
                ?? $decoded['statusMessage']
                ?? $decoded['message']
                ?? ($curlError ?: (($httpCode >= 500 || $httpCode === 429)
                    ? 'Remita is temporarily busy. Please try again in a moment.'
                    : 'Remita did not return a payment reference.'));

            return [
                'success' => false,
                'message' => (string) $message,
                'http_code' => $httpCode,
                'response' => $decoded,
            ];
        }

        return [
            'success' => true,
            'rrr' => (string) $rrr,
            'http_code' => $httpCode,
            'response' => $decoded,
        ];
    }

    /**
     * Persist an invoice and its Remita allocation atomically.
     *
     * The invoice remains the source of truth for the amount/status while the
     * child rows make every beneficiary allocation auditable and reportable.
     * Only masked account numbers are stored; the full account is never written
     * to the application database.
     */
    public static function storeInvoice(array $invoiceData, array $prepared): int
    {
        $invoiceData['base_amount'] = $prepared['base_amount'] ?? ($invoiceData['base_amount'] ?? null);
        $invoiceData['surcharge_amount'] = $prepared['surcharge_amount'] ?? ($invoiceData['surcharge_amount'] ?? 0);
        $invoiceData['split_enabled'] = !empty($prepared['split_enabled']) ? 1 : (int) ($invoiceData['split_enabled'] ?? 0);
        $invoiceData['split_details'] = ($prepared['line_item_summary'] ?? []) !== []
            ? json_encode($prepared['line_item_summary'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            : ($invoiceData['split_details'] ?? null);

        return (int) DB::transaction(function () use ($invoiceData, $prepared) {
            $invoiceId = (int) DB::table('invoices')->insertGetId($invoiceData);

            if (!empty($prepared['line_items']) && !Schema::hasTable('invoice_split_items')) {
                throw new \RuntimeException('The split-payment audit table is not available. Run the database migrations before enabling split payments.');
            }

            if (!empty($prepared['line_items'])) {
                $now = now();
                $rows = [];
                foreach ($prepared['line_items'] as $item) {
                    $account = preg_replace('/\D+/', '', (string) ($item['beneficiaryAccount'] ?? ''));
                    $amount = (float) ($item['beneficiaryAmount'] ?? 0);
                    $rows[] = [
                        'invoice_id' => $invoiceId,
                        'line_item_id' => (string) ($item['lineItemsId'] ?? 'beneficiary'),
                        'beneficiary_name' => (string) ($item['beneficiaryName'] ?? 'Beneficiary'),
                        'beneficiary_account' => $account === '' ? null : str_repeat('*', max(0, strlen($account) - 4)) . substr($account, -4),
                        'bank_code' => (string) ($item['bankCode'] ?? ''),
                        'beneficiary_amount' => $amount,
                        'is_primary' => ($item['lineItemsId'] ?? '') === 'beneficiary1' ? 1 : 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if ($rows !== []) {
                    DB::table('invoice_split_items')->insert($rows);
                }
            }

            return $invoiceId;
        });
    }

    private static function buildLineItems(int $baseKobo, int $surchargeKobo, array $beneficiaries): array
    {
        if (count($beneficiaries) !== 3) {
            throw new \InvalidArgumentException('Exactly three split beneficiaries are required.');
        }

        $percentageTotal = 0.0;
        foreach ($beneficiaries as $beneficiary) {
            $percentageTotal += (float) ($beneficiary['percentage'] ?? 0);
            if (trim((string) ($beneficiary['account_number'] ?? '')) === ''
                || trim((string) ($beneficiary['bank_code'] ?? '')) === '') {
                throw new \InvalidArgumentException('Every split beneficiary must have an account number and bank code.');
            }
        }
        if (abs($percentageTotal - 100) > 0.001) {
            throw new \InvalidArgumentException('Split beneficiary percentages must total 100%.');
        }

        $shares = array_map(
            static fn (array $beneficiary): int => (int) floor($surchargeKobo * ((float) $beneficiary['percentage'] / 100)),
            array_values($beneficiaries)
        );
        $shares[0] += $surchargeKobo - array_sum($shares);
        $lineItems = [];
        foreach (array_values($beneficiaries) as $index => $beneficiary) {
            $share = $shares[$index];
            $beneficiaryAmount = $share + ($index === 0 ? $baseKobo : 0);
            if ($beneficiaryAmount <= 0) {
                continue;
            }
            $lineItems[] = [
                'lineItemsId' => 'beneficiary' . ($index + 1),
                'beneficiaryName' => self::cleanText($beneficiary['label'] ?? ('Beneficiary ' . ($index + 1))),
                'beneficiaryAccount' => preg_replace('/\D+/', '', (string) $beneficiary['account_number']),
                'bankCode' => preg_replace('/\D+/', '', (string) $beneficiary['bank_code']),
                'beneficiaryAmount' => self::formatKobo($beneficiaryAmount),
                'deductFeeFrom' => $index === 0 ? '1' : '0',
            ];
        }

        $lineTotal = array_sum(array_map(fn ($item) => self::toKobo($item['beneficiaryAmount']), $lineItems));
        if ($lineTotal !== $baseKobo + $surchargeKobo) {
            throw new \InvalidArgumentException('Split amounts could not be reconciled with the invoice total.');
        }

        return $lineItems;
    }

    /** Return the configured UG profile for callers that need an explicit account. */
    public static function ugProfile(): array
    {
        return self::normaliseProfile(['key' => 'ug']);
    }

    /** Return the configured PG profile used by PG-designated hostel beds. */
    public static function pgProfile(): array
    {
        return self::normaliseProfile(['key' => 'pg']);
    }

    private static function normaliseProfile(?array $profile): array
    {
        $key = strtolower(trim((string) ($profile['key'] ?? 'ug')));
        if ($key === 'pg') {
            $configured = (array) config('services.remita_pg', []);
            return [
                'key' => 'pg',
                'merchant_id' => trim((string) ($configured['merchant_id'] ?? '')),
                'api_key' => trim((string) ($configured['api_key'] ?? '')),
                'public_key' => trim((string) ($configured['public_key'] ?? '')),
                'base_url' => trim((string) ($configured['base_url'] ?? SystemSettingsController::getRemitaBaseUrl())),
                'service_type_id' => trim((string) ($configured['service_type_id'] ?? '')),
            ];
        }

        return [
            'key' => 'ug',
            'merchant_id' => trim((string) config('services.remita.merchant_id')),
            'api_key' => trim((string) config('services.remita.api_key')),
            'public_key' => trim((string) config('services.remita.public_key')),
            'base_url' => trim((string) SystemSettingsController::getRemitaBaseUrl()),
            'service_type_id' => '',
        ];
    }

    private static function profileFromPrepared(array $prepared): array
    {
        $profile = $prepared['remita_profile'] ?? null;
        return is_array($profile) && !empty($profile['key'])
            ? self::normaliseProfile($profile)
            : self::normaliseProfile(['key' => $prepared['payment_source'] ?? 'ug']);
    }

    private static function decodeResponse(string $body): array
    {
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        if (preg_match('/\{.*\}/s', $body, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return [];
    }

    private static function toKobo($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private static function fromKobo(int $amount): float
    {
        return round($amount / 100, 2);
    }

    private static function formatKobo(int $amount): string
    {
        return rtrim(rtrim(number_format($amount / 100, 2, '.', ''), '0'), '.') ?: '0';
    }

    private static function cleanText($value): string
    {
        return trim(preg_replace('/[^\x20-\x7E]/', '', (string) $value)) ?: '';
    }

    private static function cleanPhone($value): string
    {
        return trim(preg_replace('/[^0-9+]/', '', (string) $value));
    }
}
