<?php

use App\Support\PortalPermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pages')) return;

        $now = now();
        $page = DB::table('pages')->whereIn('link', PortalPermission::linkCandidates('/nelfund-officer'))->first();
        if (!$page) return;

        DB::table('pages')->where('id', $page->id)->update([
            'page' => 'NELFUND',
            'updated_at' => $now,
        ]);

        if (Schema::hasTable('rolls')) {
            DB::table('rolls')
                ->whereRaw('LOWER(TRIM(username)) = ?', ['nelfund officer'])
                ->whereIn('link', PortalPermission::linkCandidates('/nelfund-officer'))
                ->update(['page' => 'NELFUND', 'updated_at' => $now]);
        }

        PortalPermission::flush();
    }

    public function down(): void
    {
        // Keep the clearer navigation label and all operational grants.
        PortalPermission::flush();
    }
};
