<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rolls')) {
            return;
        }

        // Remove every historical spelling/format used by the old navigation
        // and role-assignment screens. This is intentionally limited to the
        // role grants; the underlying tables are retained for old records.
        $links = [
            'lecture timetable', '/lecture timetable', 'lecture%20timetable',
            'exam timetable', '/exam timetable', 'exam%20timetable',
            'ca timetable', '/ca timetable', 'ca%20timetable',
            'my-lecture-timetable', '/my-lecture-timetable',
            'academic calendar', '/academic calendar', 'academic%20calendar',
            'academic calender', '/academic calender', 'academic%20calender',
        ];

        $placeholders = implode(',', array_fill(0, count($links), '?'));
        DB::table('rolls')->whereRaw('LOWER(TRIM(link)) IN (' . $placeholders . ')', array_map('strtolower', $links))->delete();
    }

    public function down(): void
    {
        // Role grants are deliberately not recreated automatically. They can
        // be assigned explicitly if the university later restores these pages.
    }
};
