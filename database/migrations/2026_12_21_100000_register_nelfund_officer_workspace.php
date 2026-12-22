<?php

use App\Support\PortalPermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('nelfund_activity_events')) {
            Schema::create('nelfund_activity_events', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('action', 80)->index();
                $table->unsignedBigInteger('invoice_id')->nullable()->index();
                $table->unsignedBigInteger('actor_id')->nullable()->index();
                $table->string('actor_username', 120)->nullable()->index();
                $table->string('actor_type', 40)->nullable();
                $table->unsignedBigInteger('student_user_id')->nullable()->index();
                $table->string('student_number', 80)->nullable()->index();
                $table->string('rrr', 80)->nullable()->index();
                $table->string('session', 30)->nullable()->index();
                $table->decimal('amount', 14, 2)->nullable();
                $table->longText('details')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (Schema::hasTable('pages')) {
            $main = 'Bursary';
            $existingFees = DB::table('pages')->whereIn('link', PortalPermission::linkCandidates('/fees due'))->first();
            if ($existingFees && trim((string) $existingFees->main) !== '') $main = $existingFees->main;
            $existing = DB::table('pages')->whereIn('link', PortalPermission::linkCandidates('/nelfund-officer'))->first();
            $now = now();
            $actions = 'view,export,getpdf';
            if ($existing) {
                DB::table('pages')->where('id', $existing->id)->update([
                    'page' => 'NELFUND', 'main' => $main, 'action' => $actions,
                    'status' => '1', 'updated_at' => $now,
                ]);
            } else {
                DB::table('pages')->insert([
                    'page' => 'NELFUND', 'link' => '/nelfund-officer', 'type' => 'Admin',
                    'main_order' => (int) ($existingFees->main_order ?? DB::table('pages')->max('main_order') + 1),
                    'sub_order' => (int) DB::table('pages')->where('main', $main)->max('sub_order') + 1,
                    'main' => $main, 'action' => $actions, 'status' => '1', 'user' => 'system',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            if (Schema::hasTable('rolls')) {
                $page = DB::table('pages')->whereIn('link', PortalPermission::linkCandidates('/nelfund-officer'))->first();
                $grant = DB::table('rolls')->whereRaw('LOWER(TRIM(username)) = ?', ['nelfund officer'])
                    ->whereIn('link', PortalPermission::linkCandidates('/nelfund-officer'))->first();
                $grantData = [
                    'username' => 'NELFUND OFFICER', 'faculty' => 'all', 'department' => 'all', 'program' => 'all', 'level' => 'all',
                    'main' => $page->main ?? $main, 'main_order' => $page->main_order ?? 0,
                    'page' => 'NELFUND', 'link' => '/nelfund-officer',
                    'sub_order' => $page->sub_order ?? 0, 'action' => $actions, 'status' => '1', 'user' => 'system',
                    'updated_at' => $now,
                ];
                if ($grant) {
                    DB::table('rolls')->where('id', $grant->id)->update($grantData);
                } else {
                    $grantData['created_at'] = $now;
                    DB::table('rolls')->insert($grantData);
                }
            }
        }

        PortalPermission::flush();
    }

    public function down(): void
    {
        // Preserve the permission row, assignments, and audit history if this
        // feature is rolled back. Removing operational finance history would
        // make the audit incomplete.
        PortalPermission::flush();
    }
};
