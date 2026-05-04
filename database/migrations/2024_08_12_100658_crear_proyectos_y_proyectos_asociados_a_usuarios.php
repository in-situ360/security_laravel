<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CrearProyectosYProyectosAsociadosAUsuarios extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name_project');
            $table->date('end_date');
            $table->unsignedInteger('user_creator_id');
            $table->string('image');
            $table->string('keyCode')->nullable();
            $table->integer('state')->default(1);
            $table->timestamps();

            $table->foreign('user_creator_id')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');

        });

        Schema::create('user_projects', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('project_id');
            $table->integer('state')->default(1);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade')->onUpdate('cascade');


        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('user_projects');
        Schema::dropIfExists('projects');
    }
}
