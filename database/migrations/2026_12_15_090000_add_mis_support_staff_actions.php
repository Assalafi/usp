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

        $append = ['assign', 'remove'];
        DB::table('pages')->whereIn('link', ['/mis-head/staff', '/mis-head%2Fstaff'])->get(['id', 'action'])->each(function ($page) use ($append): void {
            $actions = collect(explode(',', (string) ($page->action ?? '')))
                ->map(fn ($action) => strtolower(trim($action)))
                ->filter()
                ->merge($append)
                ->unique()
                ->implode(',');
            DB::table('pages')->where('id', $page->id)->update(['action' => $actions, 'updated_at' => now()]);
        });

        if (DB::getSchemaBuilder()->hasTable('rolls')) {
            DB::table('rolls')
                ->whereRaw('LOWER(TRIM(username)) = ?', ['mis head'])
                ->whereIn('link', ['/mis-head/staff', '/mis-head%2Fstaff'])
                ->get(['id', 'action'])
                ->each(function ($roll) use ($append): void {
                    $actions = collect(explode(',', (string) ($roll->action ?? '')))
                        ->map(fn ($action) => strtolower(trim($action)))
                        ->filter()
                        ->merge($append)
                        ->unique()
                        ->implode(',');
                    DB::table('rolls')->where('id', $roll->id)->update(['action' => $actions, 'updated_at' => now()]);
                });
        }

        PortalPermission::flush();
    }

    public function down(): void
    {
        // Keep the action catalogue intact so existing assignments remain safe.
    }
};
