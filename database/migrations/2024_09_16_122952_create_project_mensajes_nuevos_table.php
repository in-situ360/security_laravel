<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProjectMensajesNuevosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        Schema::dropIfExists('pn_mensajes_nuevos');
        Schema::create('pn_mensajes_nuevos', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('pn_chat_id');
            $table->unsignedInteger('mensajes_pn_chat_id');

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('pn_chat_id')->references('id')->on('pn_chats');
            $table->foreign('mensajes_pn_chat_id')->references('id')->on('mensajes_pn_chat');
        });


        
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pn_mensajes_nuevos');
    }
}
