<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTitleToDesignationsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('designations') && !Schema::hasColumn('designations', 'title')) {
            Schema::table('designations', function (Blueprint $table) {
                $table->string('title', 100)->nullable()->after('name');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('designations') && Schema::hasColumn('designations', 'title')) {
            Schema::table('designations', function (Blueprint $table) {
                $table->dropColumn('title');
            });
        }
    }
}
