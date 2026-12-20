<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('mis_staff_page_permissions')) return;
        Schema::create('mis_staff_page_permissions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('staff_id')->unique();
            $table->text('permissions');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->index('updated_by');
        });
    }
    public function down(): void { Schema::dropIfExists('mis_staff_page_permissions'); }
};
