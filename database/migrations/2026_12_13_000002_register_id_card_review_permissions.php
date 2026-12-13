<?php

use App\Support\PortalPermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pages')) {
            return;
        }

        $now = now();
        $link = '/student id card';
        $actions = ['verify', 'approve'];
        DB::table('pages')
            ->whereIn('link', PortalPermission::linkCandidates($link))
            ->get(['id', 'action'])
            ->each(function ($page) use ($actions, $now): void {
                $merged = collect(explode(',', (string) ($page->action ?? '')))
                    ->merge($actions)
                    ->map(fn ($action) => PortalPermission::normalizeAction($action))
                    ->filter()->unique()->implode(',');
                DB::table('pages')->where('id', $page->id)->update([
                    'action' => $merged,
                    'updated_at' => $now,
                ]);
            });

        if (Schema::hasTable('navigation_actions')) {
            DB::table('navigation_actions')->updateOrInsert(
                ['name' => 'verify'],
                ['label' => 'Verify ID-card documents', 'created_at' => $now, 'updated_at' => $now]
            );
            DB::table('navigation_actions')->updateOrInsert(
                ['name' => 'approve'],
                ['label' => 'Approve ID-card production', 'created_at' => $now, 'updated_at' => $now]
            );
        }

        PortalPermission::flush();
    }

    public function down(): void
    {
        // Preserve permissions already assigned to staff on rollback.
    }
};
