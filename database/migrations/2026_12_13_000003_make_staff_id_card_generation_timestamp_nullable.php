<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('staff_id_card_generations') || !Schema::hasColumn('staff_id_card_generations', 'generated_at')) {
            return;
        }

        try {
            DB::statement('ALTER TABLE `staff_id_card_generations` MODIFY `generated_at` TIMESTAMP NULL');
        } catch (\Throwable $exception) {
            // Keep installations with a restricted schema driver from failing
            // the rest of the review workflow migration.
        }
    }

    public function down(): void
    {
        // Existing review rows may legitimately have no generated timestamp;
        // do not make the column required again during rollback.
    }
};
