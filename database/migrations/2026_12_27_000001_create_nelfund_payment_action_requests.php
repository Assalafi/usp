<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('nelfund_payment_action_requests')) {
            return;
        }

        Schema::create('nelfund_payment_action_requests', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('action', 30);
            $table->string('source', 30)->nullable();
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_username', 100)->nullable();
            $table->string('status', 20)->default('pending');
            $table->longText('payload')->nullable();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->string('reviewed_username', 100)->nullable();
            $table->text('reviewed_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['actor_username', 'status']);
            $table->index(['action', 'status']);
            $table->index('invoice_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nelfund_payment_action_requests');
    }
};
