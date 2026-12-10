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
        $main = 'ID Card Production';
        $mainOrder = (int) (DB::table('pages')->where('main', $main)->min('main_order') ?: ((int) DB::table('pages')->max('main_order') + 1));
        $entries = [
            ['page' => 'MIS Head dashboard', 'link' => '/mis-head', 'actions' => 'view,summary'],
            ['page' => 'MIS unit staff', 'link' => '/mis-head/staff', 'actions' => 'view,export'],
        ];

        foreach ($entries as $entry) {
            $existing = DB::table('pages')->whereIn('link', PortalPermission::linkCandidates($entry['link']))->first();
            if ($existing) {
                DB::table('pages')->where('id', $existing->id)->update([
                    'page' => $entry['page'], 'main' => $main, 'status' => '1',
                    'action' => $entry['actions'], 'updated_at' => $now,
                ]);
                continue;
            }

            DB::table('pages')->insert([
                'main' => $main,
                'main_order' => $mainOrder,
                'page' => $entry['page'],
                'link' => PortalPermission::normalizeLink($entry['link']),
                'sub_order' => (int) DB::table('pages')->where('main', $main)->max('sub_order') + 1,
                'type' => 'Admin',
                'action' => $entry['actions'],
                'status' => '1',
                'user' => 'system',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        PortalPermission::flush();
    }

    public function down(): void
    {
        // Keep catalogue rows and any assignments intact on rollback.
    }
};
