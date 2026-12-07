<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('student_id_card_inventory_items')) {
            Schema::create('student_id_card_inventory_items', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('item_name', 150);
                $table->string('category', 20)->default('both');
                $table->unsignedInteger('quantity');
                $table->unsignedInteger('expected_production');
                $table->date('received_on');
                $table->string('reference', 120)->nullable();
                $table->text('description')->nullable();
                $table->string('status', 20)->default('active');
                $table->string('created_by', 100)->nullable();
                $table->string('updated_by', 100)->nullable();
                $table->string('cancelled_by', 100)->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'category'], 'id_card_inventory_items_status_category_idx');
                $table->index(['received_on'], 'id_card_inventory_items_received_on_idx');
            });
        }

        if (!Schema::hasTable('student_id_card_damage_records')) {
            Schema::create('student_id_card_damage_records', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('category', 20)->default('both');
                $table->unsignedInteger('quantity');
                $table->date('date_from');
                $table->date('date_to');
                $table->text('description');
                $table->string('status', 20)->default('active');
                $table->string('created_by', 100)->nullable();
                $table->string('cancelled_by', 100)->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'category'], 'id_card_damage_status_category_idx');
                $table->index(['date_from', 'date_to'], 'id_card_damage_date_range_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_id_card_damage_records');
        Schema::dropIfExists('student_id_card_inventory_items');
    }
};
