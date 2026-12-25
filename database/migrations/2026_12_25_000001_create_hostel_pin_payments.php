<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hostel_pin_payments')) {
            Schema::create('hostel_pin_payments', function (Blueprint $table) {
                $table->id();
                $table->string('registration_number', 60);
                $table->string('school', 10)->default('ug');
                $table->string('rrr', 64)->nullable();
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('status', 20)->default('pending');
                $table->string('payment_source', 20)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();

                $table->index(['registration_number', 'school', 'status'], 'hostel_pin_payment_lookup');
                $table->unique(['school', 'rrr'], 'hostel_pin_payment_rrr_unique');
            });
        }

        if (Schema::hasTable('system_settings')) {
            DB::table('system_settings')->updateOrInsert(
                ['key' => 'hostel_pin_fee'],
                [
                    'value' => '0',
                    'category' => 'hostel',
                    'type' => 'number',
                    'label' => 'Hostel PIN fee',
                    'description' => 'Amount students must pay online before they can reserve or use a UG or PG hostel space. Set to 0 only when the fee is waived.',
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_pin_payments');
        if (Schema::hasTable('system_settings')) {
            DB::table('system_settings')->where('key', 'hostel_pin_fee')->delete();
        }
    }
};
