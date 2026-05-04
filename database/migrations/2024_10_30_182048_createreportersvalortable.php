<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Createreportersvalortable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reporvalues', function (Blueprint $table) {
            $table->increments('id');
            $table->string('value');
            $table->timestamps();
        });

       /* Schema::create('reporters', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('user_reported_id');
            $table->string('description');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('user_reported_id')->references('id')->on('users')->onDelete('cascade');
        });*/

        Schema::create('reporter_reporvalue', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('reporvalue_id');
            $table->unsignedInteger('reporter_id');
            $table->timestamps();

            $table->foreign('reporvalue_id')->references('id')->on('reporvalues')->onDelete('cascade');
            $table->foreign('reporter_id')->references('id')->on('reporters')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('reporter_reporvalue');
        Schema::dropIfExists('reporvalues');
    }
}
