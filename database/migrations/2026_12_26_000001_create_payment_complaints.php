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
        if (!Schema::hasTable('payment_complaints')) {
            Schema::create('payment_complaints', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('user_id', 80)->index();
                $table->string('student_number', 100)->nullable()->index();
                $table->string('student_name', 180)->nullable();
                $table->string('service_key', 80);
                $table->string('service_label', 180);
                $table->string('sponsor', 40)->index();
                $table->string('session', 30)->index();
                $table->string('level', 20)->nullable();
                $table->string('reference', 120)->index();
                $table->decimal('amount_claimed', 14, 2)->nullable();
                $table->text('student_note')->nullable();
                $table->boolean('agreement_accepted')->default(false);
                $table->string('status', 40)->default('submitted')->index();
                $table->text('rejection_reason')->nullable();
                $table->text('admin_note')->nullable();
                $table->longText('gateway_response')->nullable();
                $table->unsignedBigInteger('invoice_id')->nullable()->index();
                $table->unsignedBigInteger('verified_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->unsignedBigInteger('rejected_by')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('rejected_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'created_at']);
                $table->index(['user_id', 'status']);
            });
        }

        if (!Schema::hasTable('payment_complaint_events')) {
            Schema::create('payment_complaint_events', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('complaint_id')->index();
                $table->string('actor_id', 80)->nullable()->index();
                $table->string('actor_name', 180)->nullable();
                $table->string('action', 60);
                $table->string('from_status', 40)->nullable();
                $table->string('to_status', 40)->nullable();
                $table->text('note')->nullable();
                $table->longText('metadata')->nullable();
                $table->timestamps();
                $table->index(['complaint_id', 'created_at']);
            });
        }

        if (Schema::hasTable('pages')) {
            $now = now();
            $link = PortalPermission::normalizeLink('/verify payments');
            $fees = DB::table('pages')->whereIn('link', PortalPermission::linkCandidates('/fees due'))->first();
            $existing = DB::table('pages')->whereIn('link', PortalPermission::linkCandidates($link))->first();
            $payload = [
                'page' => 'Verify Payments',
                'link' => $link,
                'type' => 'Admin',
                'main' => $fees->main ?? 'Bursary',
                'main_order' => (int) ($fees->main_order ?? DB::table('pages')->max('main_order') + 1),
                // Keep it directly after Fees Collection in permission lists.
                'sub_order' => (int) ($fees->sub_order ?? 0) + 1,
                'action' => 'view,verify,approve,reject,status,bulk_approve',
                'status' => '1',
                'user' => 'system',
                'updated_at' => $now,
            ];
            if ($existing) {
                DB::table('pages')->where('id', $existing->id)->update($payload);
            } else {
                DB::table('pages')->insert($payload + ['created_at' => $now]);
            }
        }

        if (Schema::hasTable('navigation_actions')) {
            $now = now();
            foreach ([
                'bulk_approve' => 'Approve payment claims in bulk',
                'reject' => 'Reject payment claims',
            ] as $name => $label) {
                DB::table('navigation_actions')->updateOrInsert(
                    ['name' => $name],
                    ['label' => $label, 'updated_at' => $now, 'created_at' => $now]
                );
            }
        }

        PortalPermission::flush();
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_complaint_events');
        Schema::dropIfExists('payment_complaints');
        PortalPermission::flush();
    }
};
