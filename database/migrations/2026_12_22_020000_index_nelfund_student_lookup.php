<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            // fullname is a TEXT column on the UG database.
            DB::statement('CREATE INDEX students_nelfund_name_lookup ON students (fullname(100))');
        } else {
            Schema::table('students', fn (Blueprint $table) => $table->index('fullname','students_nelfund_name_lookup'));
        }
    }
    public function down(): void
    {
        Schema::table('students', fn (Blueprint $table) => $table->dropIndex('students_nelfund_name_lookup'));
    }
};
