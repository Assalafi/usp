<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = ['student_id_card_generations', 'staff_id_card_generations'];

        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (!Schema::hasColumn($tableName, 'collected_at')) {
                    $table->timestamp('collected_at')->nullable()->after('generated_at');
                }
                if (!Schema::hasColumn($tableName, 'collected_by')) {
                    $table->string('collected_by', 100)->nullable()->after('collected_at');
                }
                $table->index(['collected_at'], $tableName . '_collected_at_idx');
            });
        }
    }

    public function down(): void
    {
        foreach (['student_id_card_generations', 'staff_id_card_generations'] as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (Schema::hasColumn($tableName, 'collected_by')) {
                    $table->dropColumn('collected_by');
                }
                if (Schema::hasColumn($tableName, 'collected_at')) {
                    $table->dropIndex($tableName . '_collected_at_idx');
                    $table->dropColumn('collected_at');
                }
            });
        }
    }
};
