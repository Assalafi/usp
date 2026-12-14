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
        $link = PortalPermission::normalizeLink('/college results');
        $page = DB::table('pages')->whereIn('link', PortalPermission::linkCandidates($link))->first();
        if (!$page) {
            $approve = DB::table('pages')->whereIn('link', PortalPermission::linkCandidates('/approve results'))->first();
            DB::table('pages')->insert([
                'page' => 'College Results',
                'link' => $link,
                'type' => 'Admin',
                'main_order' => (int) ($approve->main_order ?? DB::table('pages')->max('main_order') + 1),
                'sub_order' => (int) ($approve->sub_order ?? 0) + 1,
                'main' => $approve->main ?? 'Examination',
                'action' => 'view,export',
                'status' => '1',
                'user' => 'system',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('pages')->where('id', $page->id)->update([
                'page' => 'College Results',
                'action' => PortalPermission::normalizeActionList(collect(['view', 'export', $page->action])->implode(',')),
                'status' => '1',
                'updated_at' => $now,
            ]);
        }

        // Anyone who can open the approval workspace should be able to open
        // this read-only college report. Copy the existing account/role
        // grants without changing their approval permissions.
        if (!Schema::hasTable('rolls')) return;
        $source = DB::table('rolls')->whereIn('link', PortalPermission::linkCandidates('/approve results'))
            ->where(function ($query) {
                $query->whereNull('status')->orWhere('status', '!=', '0');
            })->get();
        $targetPage = DB::table('pages')->whereIn('link', PortalPermission::linkCandidates($link))->first();
        foreach ($source as $grant) {
            $exists = DB::table('rolls')->whereRaw('LOWER(TRIM(username)) = ?', [strtolower(trim((string) $grant->username))])
                ->whereIn('link', PortalPermission::linkCandidates($link))->first();
            if ($exists) {
                DB::table('rolls')->where('id', $exists->id)->update(['page' => 'College Results', 'main' => $targetPage->main ?? 'Examination', 'main_order' => $targetPage->main_order ?? 0, 'sub_order' => $targetPage->sub_order ?? 0, 'action' => PortalPermission::normalizeActionList(collect(['view', 'export', $exists->action])->implode(',')), 'status' => '1', 'updated_at' => $now]);
                continue;
            }

            $payload = (array) $grant;
            unset($payload['id']);
            $payload['page'] = 'College Results';
            $payload['link'] = $link;
            $payload['main'] = $targetPage->main ?? 'Examination';
            $payload['main_order'] = $targetPage->main_order ?? 0;
            $payload['sub_order'] = $targetPage->sub_order ?? 0;
            $payload['action'] = 'view,export';
            $payload['user'] = 'system';
            $payload['status'] = '1';
            $payload['created_at'] = $now;
            $payload['updated_at'] = $now;
            DB::table('rolls')->insert($payload);
        }

        PortalPermission::flush();
    }

    public function down(): void
    {
        // Keep the catalogue and grants on rollback so an assigned report is
        // never removed from an administrator's access configuration.
    }
};
