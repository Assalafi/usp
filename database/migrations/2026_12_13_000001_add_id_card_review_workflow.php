<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function addWorkflowColumns(string $table, bool $hasSession): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        $columns = [
            'verification_status' => fn (Blueprint $blueprint) => $blueprint->string('verification_status', 20)->default('pending'),
            'verification_comment' => fn (Blueprint $blueprint) => $blueprint->text('verification_comment')->nullable(),
            'verified_by' => fn (Blueprint $blueprint) => $blueprint->unsignedBigInteger('verified_by')->nullable(),
            'verified_at' => fn (Blueprint $blueprint) => $blueprint->timestamp('verified_at')->nullable(),
            'approval_status' => fn (Blueprint $blueprint) => $blueprint->string('approval_status', 20)->default('pending'),
            'approval_comment' => fn (Blueprint $blueprint) => $blueprint->text('approval_comment')->nullable(),
            'approved_by' => fn (Blueprint $blueprint) => $blueprint->unsignedBigInteger('approved_by')->nullable(),
            'approved_at' => fn (Blueprint $blueprint) => $blueprint->timestamp('approved_at')->nullable(),
            'resubmitted_at' => fn (Blueprint $blueprint) => $blueprint->timestamp('resubmitted_at')->nullable(),
        ];

        foreach ($columns as $name => $definition) {
            if (!Schema::hasColumn($table, $name)) {
                Schema::table($table, $definition);
            }
        }

        $index = $hasSession
            ? 'id_card_review_workflow_session_status_idx'
            : 'id_card_review_workflow_status_idx';
        try {
            Schema::table($table, function (Blueprint $blueprint) use ($hasSession, $index): void {
                $columns = $hasSession
                    ? ['session', 'verification_status', 'approval_status']
                    : ['verification_status', 'approval_status'];
                $blueprint->index($columns, $index);
            });
        } catch (\Throwable $exception) {
            // The index may already exist on an installation that was partially
            // migrated. The columns remain safe to use without it.
        }

        // Cards generated before this workflow became mandatory are historical
        // completed records. Preserve their state and do not make them appear
        // as unreviewed work.
        DB::table($table)
            ->whereNotNull('generated_at')
            ->where(function ($query): void {
                $query->whereNull('verification_status')->orWhere('verification_status', 'pending');
            })
            ->update([
                'verification_status' => 'verified',
                'verified_at' => DB::raw('COALESCE(generated_at, updated_at)'),
            ]);
        DB::table($table)
            ->whereNotNull('generated_at')
            ->where(function ($query): void {
                $query->whereNull('approval_status')->orWhere('approval_status', 'pending');
            })
            ->update([
                'approval_status' => 'approved',
                'approved_at' => DB::raw('COALESCE(generated_at, updated_at)'),
            ]);
    }

    public function up(): void
    {
        $this->addWorkflowColumns('student_id_card_generations', true);
        if (Schema::hasTable('staff_id_card_generations') && Schema::hasColumn('staff_id_card_generations', 'generated_at')) {
            try {
                Schema::table('staff_id_card_generations', function (Blueprint $blueprint): void {
                    $blueprint->timestamp('generated_at')->nullable()->change();
                });
            } catch (\Throwable $exception) {
                // Some legacy installations do not include the schema-change
                // driver. The workflow remains usable where the column is
                // already nullable; the migration will not abort deployment.
            }
        }
        $this->addWorkflowColumns('staff_id_card_generations', false);
    }

    public function down(): void
    {
        foreach (['student_id_card_generations', 'staff_id_card_generations'] as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach (['verification_status', 'verification_comment', 'verified_by', 'verified_at', 'approval_status', 'approval_comment', 'approved_by', 'approved_at', 'resubmitted_at'] as $column) {
                if (Schema::hasColumn($table, $column)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($column));
                }
            }
        }
    }
};
