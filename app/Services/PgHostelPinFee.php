<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PgHostelPinFee
{
    /** Fetch the authoritative PG-configured Hostel PIN Fee server-to-server. */
    public function get(): ?float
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
            ])->connectTimeout(5)->timeout(10)->get($url);

            if (! $response->successful() || ! $response->json('success')) {
                return null;
            }

            $fee = $response->json('data.fee');
            return is_numeric($fee) && (float) $fee > 0 ? (float) $fee : null;
        } catch (\Throwable $exception) {
            report($exception);
            return null;
        }
    }
}
