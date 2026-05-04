<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTraduccionLanguajesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('translate-languajes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('value');
            $table->string('language_code');
            $table->unsignedInteger('languaje_id');
            $table->timestamps();

            $table->foreign('languaje_id')->references('id')->on('languajes')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('translate-languajes');
    }
}
