<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PgHostelPinFee
{
    /** Fetch PG's authoritative fee and Remita allocation settings server-to-server. */
    public function getConfig(): ?array
    {
        $url = trim((string) config('app.pg_hostel_pin_fee_api_url', ''));
        $key = trim((string) (config('app.pg_profile_api_key') ?: config('app.hostel_api_key', '')));
        if ($url === '' || $key === '') {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'X-API-Key' => $key,
                'Accept' => 'application/json',
            ])->timeout(10)->get($url);

            if (! $response->successful() || ! $response->json('success')) {
                return null;
            }

            $fee = $response->json('data.fee');
            $service = $response->json('data.service');
            $splitSettings = $response->json('data.split_settings');
            if (! is_numeric($fee) || (float) $fee <= 0 || ! is_array($service)
                || trim((string) ($service['service_type_id'] ?? '')) === '' || ! is_array($splitSettings)) {
                return null;
            }

            return [
                'fee' => (float) $fee,
                'service' => [
                    'service_type_id' => trim((string) $service['service_type_id']),
                    'active' => filter_var($service['active'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'split_enabled' => filter_var($service['split_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'surcharge' => max(0, (float) ($service['surcharge'] ?? 0)),
                ],
                'split_settings' => [
                    'enabled' => filter_var($splitSettings['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'beneficiaries' => array_values(array_filter((array) ($splitSettings['beneficiaries'] ?? []), static function ($beneficiary): bool {
                        return is_array($beneficiary);
                    })),
                ],
            ];
        } catch (\Throwable $exception) {
            report($exception);
            return null;
        }
    }

    /** Fetch the authoritative PG-configured Hostel PIN Fee server-to-server. */
    public function get(): ?float
    {
        return $this->getConfig()['fee'] ?? null;
    }
}
