<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AñadirDescprcionYBoleanoAdmin extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('user_projects', function (Blueprint $table) {
            $table->boolean('is_admin')->default(0);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->string('description')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {

        Schema::table('projects', function (Blueprint $table) {
            
            $table->dropColumn("description");
        });

        Schema::table('user_projects', function (Blueprint $table) {
            
            $table->dropColumn("is_admin");
        });
    }
}
