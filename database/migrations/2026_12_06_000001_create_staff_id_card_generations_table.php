<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStaffIdCardGenerationsTable extends Migration
{
    public function up()
    {
        Schema::create('staff_id_card_generations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('staff_id')->unique();
            $table->string('generated_by')->nullable();
            $table->timestamp('generated_at');
            $table->timestamps();
        });
    }

    public function down() { Schema::dropIfExists('staff_id_card_generations'); }
}
