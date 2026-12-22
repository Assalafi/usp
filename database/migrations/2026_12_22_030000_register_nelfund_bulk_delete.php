<?php

use App\Support\PortalPermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        foreach (['pages', 'rolls'] as $table) {
            $query = DB::table($table)->whereIn('link', PortalPermission::linkCandidates('/nelfund-officer'));
            if ($table === 'rolls') {
                $query->whereRaw('LOWER(TRIM(username)) = ?', ['nelfund officer']);
            }
            foreach ($query->get(['id', 'action']) as $row) {
                $actions = array_values(array_filter(array_unique(array_merge(
                    array_map('trim', explode(',', (string) $row->action)),
                    ['bulk_delete']
                ))));
                DB::table($table)->where('id', $row->id)->update([
                    'action' => implode(',', $actions),
                    'updated_at' => now(),
                ]);
            }
        }
        PortalPermission::flush();
    }

    public function down(): void
    {
        foreach (['pages', 'rolls'] as $table) {
            $query = DB::table($table)->whereIn('link', PortalPermission::linkCandidates('/nelfund-officer'));
            if ($table === 'rolls') {
                $query->whereRaw('LOWER(TRIM(username)) = ?', ['nelfund officer']);
            }
            foreach ($query->get(['id', 'action']) as $row) {
                $actions = array_values(array_filter(array_map('trim', explode(',', (string) $row->action)), fn ($action) => $action !== 'bulk_delete'));
                DB::table($table)->where('id', $row->id)->update([
                    'action' => implode(',', $actions),
                    'updated_at' => now(),
                ]);
            }
        }
        PortalPermission::flush();
    }
};
