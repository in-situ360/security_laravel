<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTraduccionPnmensajesChats extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('translate-pnmensajes-chats', function (Blueprint $table) {
            $table->increments('id');
            $table->string('texto');
            $table->string('language_code');
            $table->unsignedInteger('mensaje_pnchat_id');
            $table->timestamps();

            $table->foreign('mensaje_pnchat_id')->references('id')->on('mensajes_pn_chat')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('translate-pnmensajes-chats');
    }
}
