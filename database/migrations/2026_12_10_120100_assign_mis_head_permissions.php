<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('rolls') || !DB::getSchemaBuilder()->hasTable('pages')) {
            return;
        }

        $pages = DB::table('pages')->whereIn('link', ['/mis-head', '/mis-head/staff'])->get();
        foreach ($pages as $page) {
            $exists = DB::table('rolls')
                ->whereRaw('LOWER(TRIM(username)) = ?', ['mis head'])
                ->where('link', $page->link)
                ->first();
            if ($exists) {
                continue;
            }

            DB::table('rolls')->insert([
                'username' => 'MIS HEAD',
                'faculty' => 'all',
                'department' => 'all',
                'program' => 'all',
                'level' => 'all',
                'main' => $page->main,
                'main_order' => $page->main_order,
                'page' => $page->page,
                'link' => $page->link,
                'sub_order' => $page->sub_order,
                'action' => $page->action ?: 'view',
                'status' => $page->status ?? '1',
                'user' => 'system',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('rolls')->whereRaw('LOWER(TRIM(username)) = ?', ['mis head'])
            ->whereIn('link', ['/mis-head', '/mis-head/staff'])->delete();
    }
};
