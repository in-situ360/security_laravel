<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTraduccionPgChats extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('translate-pg-chats', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nombre');
            $table->string('language_code');
            $table->unsignedInteger('pg_chat_id');
            $table->timestamps();

            $table->foreign('pg_chat_id')->references('id')->on('pg_chats')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('translate-pg-chats');
    }
}
