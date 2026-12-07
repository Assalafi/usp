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
        $actions = ['inventory', 'inventory_item_create', 'inventory_damage_create', 'inventory_update', 'inventory_cancel', 'inventory_export'];
        $page = DB::table('pages')
            ->whereIn('link', PortalPermission::linkCandidates($link))
            ->orderBy('id')
            ->first();

        if ($page) {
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
        }

        if (Schema::hasTable('navigation_actions')) {
            $labels = [
                'inventory' => 'View ID-card inventory',
                'inventory_item_create' => 'Add inventory items',
                'inventory_damage_create' => 'Register damaged cards',
                'inventory_update' => 'Update inventory records',
                'inventory_cancel' => 'Cancel inventory records',
                'inventory_export' => 'Export inventory reports',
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
        // Keep the action catalogue and assignments on rollback.
    }
};
