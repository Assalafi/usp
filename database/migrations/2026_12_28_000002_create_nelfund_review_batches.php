<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('nelfund_review_batches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('owner', 100);
            $table->string('scope', 20);
            $table->text('filters');
            $table->string('note', 500)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamps();
            $table->index(['owner', 'created_at']);
        });
        Schema::create('nelfund_review_items', function (Blueprint $table) {
            $table->uuid('batch_id');
            $table->unsignedBigInteger('request_id');
            $table->char('fingerprint', 64);
            $table->string('officer', 100);
            $table->string('source', 30);
            $table->string('action', 30);
            $table->unsignedInteger('payments');
            $table->unsignedInteger('updates');
            $table->unsignedInteger('warnings');
            $table->decimal('amount', 20, 2)->nullable();
            $table->string('state', 16)->default('waiting');
            $table->unsignedInteger('applied')->default(0);
            $table->text('message')->nullable();
            $table->primary(['batch_id','request_id']);
            $table->index(['batch_id','state','request_id']);
            $table->foreign('batch_id')->references('id')->on('nelfund_review_batches')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nelfund_review_items');
        Schema::dropIfExists('nelfund_review_batches');
    }
};
