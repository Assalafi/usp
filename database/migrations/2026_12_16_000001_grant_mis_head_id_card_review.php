<?php

use App\Support\PortalPermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pages') || !Schema::hasTable('rolls')) {
            return;
        }

        $link = '/student id card';
        $page = DB::table('pages')->whereIn('link', PortalPermission::linkCandidates($link))->first();
        if (!$page) {
            return;
        }

        $actions = ['view', 'verify', 'approve'];
        $existing = DB::table('rolls')
            ->whereRaw('LOWER(TRIM(username)) = ?', ['mis head'])
            ->whereIn('link', PortalPermission::linkCandidates($link))
            ->first();

        if ($existing) {
            $merged = collect(explode(',', (string) ($existing->action ?? '')))
                ->merge($actions)
                ->map(fn ($action) => PortalPermission::normalizeAction($action))
                ->filter()->unique()->implode(',');
            DB::table('rolls')->where('id', $existing->id)->update([
                'action' => $merged,
                'status' => '1',
                'updated_at' => now(),
            ]);
        } else {
            DB::table('rolls')->insert([
                'username' => 'MIS HEAD',
                'page' => $page->page ?: 'Card Production Centre',
                'link' => $link,
                'type' => $page->type,
                'main_order' => $page->main_order,
                'sub_order' => ((int) ($page->sub_order ?? 0)) + 1,
                'main' => $page->main ?: 'ID Card Production',
                'roll_level' => 'all',
                'faculty' => 'all',
                'department' => 'all',
                'program' => 'all',
                'level' => 'all',
                'action' => implode(',', $actions),
                'status' => '1',
                'user' => 'system',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        PortalPermission::flush();
    }

    public function down(): void
    {
        // Preserve the grant if this migration is rolled back; removing a
        // live approval permission could hide an active workflow unexpectedly.
    }
};
