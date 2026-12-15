<?php

use App\Support\PortalPermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('pages')) {
            return;
        }

        $append = ['bulk_assign', 'bulk_remove'];
        foreach (['pages', 'rolls'] as $table) {
            if (!DB::getSchemaBuilder()->hasTable($table)) continue;

            $query = DB::table($table)->whereIn('link', ['/mis-head/staff', '/mis-head%2Fstaff']);
            if ($table === 'rolls') {
                $query->whereRaw('LOWER(TRIM(username)) = ?', ['mis head']);
            }
            $query->get(['id', 'action'])->each(function ($row) use ($table, $append): void {
                $actions = collect(explode(',', (string) ($row->action ?? '')))
                    ->map(fn ($action) => strtolower(trim($action)))
                    ->filter()
                    ->merge($append)
                    ->unique()
                    ->implode(',');
                DB::table($table)->where('id', $row->id)->update(['action' => $actions, 'updated_at' => now()]);
            });
        }

        PortalPermission::flush();
    }

    public function down(): void
    {
        // Keep the action catalogue intact so existing assignments remain safe.
    }
};
