<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProjectCredits extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('project_credits')->default(0); 
        });
        Schema::table('projects', function (Blueprint $table) {
            $table->boolean('from_project_credits')->default(0); 
        });

        Schema::create('project_prices', function (Blueprint $table) {
            $table->increments('id');
            $table->decimal('price', 10, 8);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {

        Schema::dropIfExists('project_prices');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('project_credits');   
        });
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('from_project_credits');   
        });
    }
}
