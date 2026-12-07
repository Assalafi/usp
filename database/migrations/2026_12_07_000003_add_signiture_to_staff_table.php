<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('staff') || Schema::hasColumn('staff', 'signiture')) {
            return;
        }

        Schema::table('staff', function (Blueprint $table): void {
            $table->string('signiture')->nullable()->after('picture');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('staff') && Schema::hasColumn('staff', 'signiture')) {
            Schema::table('staff', function (Blueprint $table): void {
                $table->dropColumn('signiture');
            });
        }
    }
};
