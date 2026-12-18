<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;

/** Read-only gateway checks. Only the caller may settle an owned invoice. */
class RemitaVerificationService
{
    private $http;

    public function __construct(Factory $http)
    {
        $this->http = $http;
    }

    /**
     * Read a Remita reference that has no local invoice yet.
     *
     * This intentionally does not settle anything. It only establishes the
     * gateway state and returns the small set of fields an administrator needs
     * to reconcile an externally-created successful payment safely.
     */
    public function lookupReference(string $rrr, string $baseUrl, string $merchantId, string $apiKey): array
    {
        $rrr = trim($rrr);
        $baseUrl = rtrim(trim($baseUrl), '/');
        $merchantId = trim($merchantId);
        $apiKey = trim($apiKey);
        if (!preg_match('/^\d{12}$/', $rrr)) {
            return ['state' => 'review', 'reason' => 'invalid_reference', 'attempts' => []];
        }
        if ($merchantId === '' || $apiKey === '' || !filter_var($baseUrl, FILTER_VALIDATE_URL)
            || parse_url($baseUrl, PHP_URL_SCHEME) !== 'https') {
            return ['state' => 'unavailable', 'reason' => 'configuration', 'attempts' => []];
        }

        $attempts = [];
        $observed = null;
        for ($round = 0; $round < 2; $round++) {
            if ($round > 0) {
                usleep(200000);
            }
            foreach (['status.reg', 'orderstatus.reg'] as $endpoint) {
                $hash = hash('sha512', $rrr . $apiKey . $merchantId);
                $url = $baseUrl . '/remita/exapp/api/v1/send/api/echannelsvc/'
                    . rawurlencode($merchantId) . '/' . rawurlencode($rrr) . '/' . $hash . '/' . $endpoint;
                try {
                    $response = $this->http->withHeaders([
                        'Content-Type' => 'application/json',
                        'Authorization' => 'remitaConsumerKey=' . $merchantId . ',remitaConsumerToken=' . $hash,
                    ])->timeout(5)->withOptions(['connect_timeout' => 3, 'allow_redirects' => false])->get($url);
                } catch (ConnectionException $e) {
                    $attempts[] = ['endpoint' => $endpoint, 'http' => 0];
                    continue;
                }

                $attempts[] = ['endpoint' => $endpoint, 'http' => $response->status()];
                if ($response->status() !== 200) {
                    continue;
                }
                $payload = $response->json();
                if (!is_array($payload) || !is_scalar($payload['status'] ?? null)) {
                    continue;
                }
                $status = trim((string) $payload['status']);
                $returnedRrr = $payload['rrr'] ?? $payload['RRR'] ?? null;
                if ($returnedRrr !== null && (!is_scalar($returnedRrr) || trim((string) $returnedRrr) !== $rrr)) {
                    return ['state' => 'review', 'reason' => 'reference_mismatch', 'attempts' => $attempts];
                }
                $details = [
                    'status' => $status,
                    'rrr' => $returnedRrr !== null && is_scalar($returnedRrr) ? trim((string) $returnedRrr) : $rrr,
                    'amount' => is_numeric($payload['amount'] ?? null) ? (float) $payload['amount'] : null,
                    'orderId' => is_scalar($payload['orderId'] ?? null) ? trim((string) $payload['orderId']) : null,
                    'serviceTypeId' => is_scalar($payload['serviceTypeId'] ?? null) ? trim((string) $payload['serviceTypeId']) : null,
                    'payerName' => is_scalar($payload['payerName'] ?? ($payload['customerName'] ?? null))
                        ? trim((string) ($payload['payerName'] ?? $payload['customerName'])) : null,
                    'payerEmail' => is_scalar($payload['payerEmail'] ?? ($payload['customerEmail'] ?? ($payload['email'] ?? null)))
                        ? trim((string) ($payload['payerEmail'] ?? $payload['customerEmail'] ?? $payload['email'])) : null,
                    'payerPhone' => is_scalar($payload['payerPhone'] ?? ($payload['customerPhone'] ?? ($payload['phone'] ?? null)))
                        ? trim((string) ($payload['payerPhone'] ?? $payload['customerPhone'] ?? $payload['phone'])) : null,
                    'paymentDate' => is_scalar($payload['paymentDate'] ?? null) ? trim((string) $payload['paymentDate']) : null,
                    'paymentChannel' => is_scalar($payload['paymentChannel'] ?? ($payload['channel'] ?? null))
                        ? trim((string) ($payload['paymentChannel'] ?? $payload['channel'])) : null,
                ];
                if (in_array($status, ['00', '01'], true)) {
                    if ($returnedRrr === null || !is_scalar($returnedRrr)
                        || trim((string) $returnedRrr) !== $rrr
                        || $details['amount'] === null || $details['amount'] <= 0) {
                        $observed = array_merge(['state' => 'review', 'reason' => 'incomplete_success_response'], $details);
                        continue;
                    }
                    return array_merge(['state' => 'paid'], $details, ['attempts' => $attempts]);
                }
                if ($status === '021') {
                    return array_merge(['state' => 'pending'], $details, ['attempts' => $attempts]);
                }
                $observed = array_merge(['state' => 'failed'], $details);
            }
            if ($observed !== null) {
                break;
            }
        }

        return array_merge($observed ?? ['state' => 'unavailable', 'reason' => 'gateway_unavailable'], ['attempts' => $attempts]);
    }

    public function verify(object $invoice, string $baseUrl, string $merchantId, string $apiKey): array
    {
        $baseUrl = rtrim(trim($baseUrl), '/');
        $merchantId = trim($merchantId);
        $apiKey = trim($apiKey);
        if ($merchantId === '' || $apiKey === '' || !filter_var($baseUrl, FILTER_VALIDATE_URL)
            || parse_url($baseUrl, PHP_URL_SCHEME) !== 'https') {
            return ['state' => 'unavailable', 'reason' => 'configuration', 'attempts' => []];
        }

        $rrr = trim((string) $invoice->rrr);
        $orderId = trim((string) ($invoice->orderId ?? ''));
        $targets = [[$rrr, 'status.reg']];
        if ($orderId !== '') {
            $targets[] = [$orderId, 'orderstatus.reg'];
        }
        $observed = null;
        $attempts = [];

        // At most four requests (20 seconds total network timeout). A real
        // pending response survives an unavailable alternate endpoint.
        for ($round = 0; $round < 2; $round++) {
            if ($round > 0) {
                usleep(200000);
            }
            foreach ($targets as [$reference, $endpoint]) {
                $hash = hash('sha512', $reference . $apiKey . $merchantId);
                $url = $baseUrl . '/remita/exapp/api/v1/send/api/echannelsvc/'
                    . rawurlencode($merchantId) . '/' . rawurlencode($reference) . '/' . $hash . '/' . $endpoint;
                try {
                    $response = $this->http->withHeaders([
                        'Content-Type' => 'application/json',
                        'Authorization' => 'remitaConsumerKey=' . $merchantId . ',remitaConsumerToken=' . $hash,
                    ])->timeout(5)->withOptions(['connect_timeout' => 3, 'allow_redirects' => false])->get($url);
                } catch (ConnectionException $e) {
                    $attempts[] = ['endpoint' => $endpoint, 'http' => 0];
                    continue;
                }

                $attempts[] = ['endpoint' => $endpoint, 'http' => $response->status()];
                if ($response->status() !== 200) {
                    continue;
                }
                $payload = $response->json();
                if (!is_array($payload) || !is_scalar($payload['status'] ?? null)) {
                    continue;
                }
                $status = trim((string) $payload['status']);
                if (!in_array($status, ['00', '01', '021', '023'], true)) {
                    continue;
                }
                $returnedRrr = $payload['rrr'] ?? $payload['RRR'] ?? null;
                $returnedOrder = $payload['orderId'] ?? null;
                if (($returnedRrr !== null && $rrr !== '' && (!is_scalar($returnedRrr) || trim((string) $returnedRrr) !== $rrr))
                    || ($returnedOrder !== null && $orderId !== ''
                        && (!is_scalar($returnedOrder) || trim((string) $returnedOrder) !== $orderId))) {
                    return ['state' => 'review', 'reason' => 'reference_mismatch', 'attempts' => $attempts];
                }

                if (in_array($status, ['00', '01'], true)) {
                    // Success must positively identify this RRR and match the
                    // original billed total, including any recorded surcharge.
                    if ($returnedRrr === null || !is_scalar($returnedRrr) || trim((string) $returnedRrr) === '') {
                        continue;
                    }
                    if (!is_numeric($payload['amount'] ?? null)
                        || !is_numeric($invoice->amount ?? null)
                        || (float) $invoice->amount <= 0
                        || (int) round((float) $payload['amount'] * 100) !== (int) round((float) $invoice->amount * 100)) {
                        return ['state' => 'review', 'reason' => 'amount_mismatch', 'attempts' => $attempts];
                    }
                    if (isset($payload['serviceTypeId']) && !empty($invoice->serviceTypeId)
                        && (string) $payload['serviceTypeId'] !== (string) $invoice->serviceTypeId) {
                        return ['state' => 'review', 'reason' => 'service_mismatch', 'attempts' => $attempts];
                    }
                    return ['state' => 'paid', 'status' => $status, 'rrr' => trim((string) $returnedRrr), 'attempts' => $attempts];
                }

                if ($status === '021') {
                    // Remita can report a valid reference as pending. Preserve
                    // that reference so a timeout during initialisation never
                    // causes the portal to create a second invoice.
                    $pendingRrr = is_scalar($returnedRrr) ? trim((string) $returnedRrr) : '';
                    if ($pendingRrr !== '') {
                        if (isset($payload['amount']) && is_numeric($payload['amount'])
                            && is_numeric($invoice->amount ?? null)
                            && (int) round((float) $payload['amount'] * 100) !== (int) round((float) $invoice->amount * 100)) {
                            return ['state' => 'review', 'reason' => 'amount_mismatch', 'attempts' => $attempts];
                        }
                        if (isset($payload['serviceTypeId']) && !empty($invoice->serviceTypeId)
                            && (string) $payload['serviceTypeId'] !== (string) $invoice->serviceTypeId) {
                            return ['state' => 'review', 'reason' => 'service_mismatch', 'attempts' => $attempts];
                        }
                        $observed = ['state' => 'pending', 'status' => $status, 'rrr' => $pendingRrr];
                    } else {
                        $observed = ['state' => 'pending', 'status' => $status];
                    }
                } elseif ($observed === null) {
                    $observed = ['state' => 'unavailable', 'reason' => 'reference_not_resolved'];
                }
            }
            // Do not keep retrying a definitive pending response. The alternate
            // endpoint has already had a chance to report a newer settlement.
            if (($observed['state'] ?? null) === 'pending') {
                break;
            }
        }

        return array_merge($observed ?? ['state' => 'unavailable', 'reason' => 'gateway_unavailable'], ['attempts' => $attempts]);
    }
}
