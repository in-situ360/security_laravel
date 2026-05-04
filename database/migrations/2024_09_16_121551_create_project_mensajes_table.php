<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProjectMensajesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('mensajes_pn_chat', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('pn_chat_id');
            $table->text('texto')->nullable();
            $table->string('imagen')->nullable();
            $table->string('video')->nullable();
            $table->string('archive_audio')->nullable(); 
            $table->string('archive')->nullable();  
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('pn_chat_id')->references('id')->on('pn_chats');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('mensajes_pn_chat');
    }
}
