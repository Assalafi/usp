<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class IdCardAudit
{
    public static function record(string $action, string $subjectType, $subjectId, array $details = []): void
    {
        if (!Schema::hasTable('id_card_audit_events')) return;
        DB::table('id_card_audit_events')->insert([
            'action' => substr($action, 0, 80),
            'subject_type' => substr($subjectType, 0, 40),
            'subject_id' => (string) $subjectId,
            'actor_id' => is_numeric(session('id')) ? (int) session('id') : null,
            'actor_username' => substr((string) (session('username') ?: session('email') ?: 'system'), 0, 120),
            'actor_type' => substr((string) (session('accType') ?: 'system'), 0, 40),
            'details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            'created_at' => now(),
        ]);
    }
}
