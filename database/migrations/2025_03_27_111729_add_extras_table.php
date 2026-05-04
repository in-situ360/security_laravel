<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExtrasTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('advertisements', function (Blueprint $table) {
            $table->integer('min_age')->nullable();
            $table->integer('max_age')->nullable();
            $table->boolean('featured')->default(false);
            $table->integer('impressions')->default(0);
            
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('advertisements', function (Blueprint $table) {
            $table->dropColumn('min_age');
            $table->dropColumn('max_age');
            $table->dropColumn('featured');
            $table->dropColumn('impressions');
        });
    }
}
