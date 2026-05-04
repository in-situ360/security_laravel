<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateMensajesNuevosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::dropIfExists('mensajes_nuevos');

        Schema::create('mensajes_nuevos', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('chat_id');
            $table->unsignedInteger('mensaje_id');
        });

        Schema::table('mensajes_nuevos',function (Blueprint $table){
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('chat_id')->references('id')->on('chats');
            $table->foreign('mensaje_id')->references('id')->on('mensajes_chat');

        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('mensajes_nuevos');
    }
}
