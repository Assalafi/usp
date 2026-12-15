<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('inter_university_transfer', 'new_hod_recommended_level')) {
            Schema::table('inter_university_transfer', function (Blueprint $table) {
                $table->string('new_hod_recommended_level', 3)
                    ->nullable()
                    ->after('unimaid_hod_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('inter_university_transfer', 'new_hod_recommended_level')) {
            Schema::table('inter_university_transfer', function (Blueprint $table) {
                $table->dropColumn('new_hod_recommended_level');
            });
        }
    }
};
