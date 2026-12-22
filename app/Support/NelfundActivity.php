<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class NelfundActivity
{
    private static ?bool $tableAvailable = null;

    public static function record(string $action, ?int $invoiceId = null, array $details = []): void
    {
        if (self::$tableAvailable === null) {
            self::$tableAvailable = Schema::hasTable('nelfund_activity_events');
        }
        if (!self::$tableAvailable) {
            return;
        }

        $username = trim((string) (session('username') ?: session('email') ?: 'system'));
        DB::table('nelfund_activity_events')->insert([
            'action' => substr($action, 0, 80),
            'invoice_id' => $invoiceId,
            'actor_id' => is_numeric(session('id')) ? (int) session('id') : null,
            'actor_username' => substr($username, 0, 120),
            'actor_type' => substr((string) (session('accType') ?: 'system'), 0, 40),
            'student_user_id' => isset($details['student_user_id']) ? (int) $details['student_user_id'] : null,
            'student_number' => isset($details['student_number']) ? substr((string) $details['student_number'], 0, 80) : null,
            'rrr' => isset($details['rrr']) ? substr((string) $details['rrr'], 0, 80) : null,
            'session' => isset($details['session']) ? substr((string) $details['session'], 0, 30) : null,
            'amount' => isset($details['amount']) ? (float) $details['amount'] : null,
            'details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            'created_at' => now(),
        ]);
    }
}
