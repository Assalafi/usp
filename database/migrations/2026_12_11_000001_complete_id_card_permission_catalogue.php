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
        $actions = [
            'view',
            'idcard',
            'update',
            'media',
            'issue',
            'resolve_issue',
            'collect',
            'inventory',
            'inventory_item_create',
            'inventory_damage_create',
            'inventory_update',
            'inventory_cancel',
            'inventory_export',
            'summary',
            'export',
        ];

        DB::table('pages')
            ->whereIn('link', PortalPermission::linkCandidates($link))
            ->get(['id', 'action'])
            ->each(function ($page) use ($actions, $now): void {
                $merged = collect(explode(',', (string) ($page->action ?? '')))
                    ->merge($actions)
                    ->map(fn ($action) => PortalPermission::normalizeAction($action))
                    ->filter()
                    ->unique()
                    ->implode(',');

                DB::table('pages')->where('id', $page->id)->update([
                    'action' => $merged,
                    'updated_at' => $now,
                ]);
            });

        if (Schema::hasTable('navigation_actions')) {
            $labels = [
                'idcard' => 'Generate or open ID cards',
                'collect' => 'Record ID-card collection',
                'media' => 'Update card photo and signature',
                'issue' => 'Record an ID-card issue',
                'resolve_issue' => 'Resolve an ID-card issue',
                'inventory' => 'View ID-card inventory',
                'inventory_item_create' => 'Register received card stock',
                'inventory_damage_create' => 'Register damaged cards',
                'inventory_update' => 'Update inventory records',
                'inventory_cancel' => 'Cancel inventory records',
                'inventory_export' => 'Export inventory reports',
                'summary' => 'View ID-card production summary',
            ];

            foreach ($labels as $name => $label) {
                DB::table('navigation_actions')->updateOrInsert(
                    ['name' => $name],
                    ['label' => $label, 'created_at' => $now, 'updated_at' => $now]
                );
            }
        }

        PortalPermission::flush();
    }

    public function down(): void
    {
        // Keep existing permission assignments and the action catalogue on rollback.
    }
};
