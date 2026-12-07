<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $append = static function (?string $actions): string {
            $parts = collect(explode(',', (string) $actions))
                ->map(fn ($action) => trim($action))
                ->filter()->values();
            if (!$parts->contains(fn ($action) => strtolower($action) === 'collect')) {
                $parts->push('collect');
            }
            return $parts->implode(',');
        };

        DB::table('pages')->where('link', '/student id card')->get(['id', 'action'])->each(function ($page) use ($append): void {
            DB::table('pages')->where('id', $page->id)->update(['action' => $append($page->action), 'updated_at' => now()]);
        });

        DB::table('rolls')->where('link', '/student id card')->where('action', 'like', '%idcard%')
            ->get(['id', 'action'])->each(function ($roll) use ($append): void {
                DB::table('rolls')->where('id', $roll->id)->update(['action' => $append($roll->action)]);
            });
    }

    public function down(): void
    {
        $remove = static function (?string $actions): string {
            return collect(explode(',', (string) $actions))
                ->map(fn ($action) => trim($action))
                ->filter(fn ($action) => strtolower($action) !== 'collect')
                ->values()->implode(',');
        };

        DB::table('pages')->where('link', '/student id card')->get(['id', 'action'])->each(function ($page) use ($remove): void {
            DB::table('pages')->where('id', $page->id)->update(['action' => $remove($page->action), 'updated_at' => now()]);
        });
        DB::table('rolls')->where('link', '/student id card')->get(['id', 'action'])->each(function ($roll) use ($remove): void {
            DB::table('rolls')->where('id', $roll->id)->update(['action' => $remove($roll->action)]);
        });
    }
};
