<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWeblinksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('webLinks', function (Blueprint $table) {
            $table->increments('id');
            $table->string('value');
            $table->string('route');
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->timestamps();
        });

        Schema::create('translate-webLinks', function (Blueprint $table) {
            $table->increments('id');
            $table->string('value');
            $table->string('language_code');
            $table->unsignedInteger('webLink_id');
            $table->foreign('webLink_id')->references('id')->on('webLinks')->onDelete('cascade')->onUpdate('cascade');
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
        Schema::dropIfExists('webLinks');
        Schema::dropIfExists('translate-webLinks');
    }
}
