<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_complaints', function (Blueprint $table) {
            $table->timestamp('dashboard_dismissed_at')->nullable();
            $table->unsignedBigInteger('resubmitted_from_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('payment_complaints', function (Blueprint $table) {
            $table->dropUnique(['resubmitted_from_id']);
            $table->dropColumn(['dashboard_dismissed_at', 'resubmitted_from_id']);
        });
    }
};
