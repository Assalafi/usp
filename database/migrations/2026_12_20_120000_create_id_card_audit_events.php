<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('id_card_audit_events')) return;
        Schema::create('id_card_audit_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('action', 80);
            $table->string('subject_type', 40);
            $table->string('subject_id', 100)->index();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('actor_username', 120)->index();
            $table->string('actor_type', 40)->nullable();
            $table->text('details')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void { Schema::dropIfExists('id_card_audit_events'); }
};
