<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CrearPgChats extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('pg_chats', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('project_id');
            $table->string('nombre')->nullable();
            $table->string('imagen')->nullable();
            $table->timestamps();

            $table->foreign('project_id')->references('id')->on('projects')->onUpdate('cascade')->onDelete('cascade');

        });

       

       

        Schema::create('usuarios_pg_chats', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            
            $table->unsignedInteger('pg_chat_id');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('pg_chat_id')->references('id')->on('pg_chats')->onUpdate('cascade')->onDelete('cascade');
        });


        Schema::create('mensajes_pg_chat', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('pg_chat_id');
            $table->text('texto')->nullable();
            $table->string('imagen')->nullable();
            $table->string('video')->nullable();
            $table->string('archive_audio')->nullable(); 
            $table->string('archive')->nullable();  
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('pg_chat_id')->references('id')->on('pg_chats');
        });

        Schema::dropIfExists('pg_mensajes_nuevos');
        Schema::create('pg_mensajes_nuevos', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('pg_chat_id');
            $table->unsignedInteger('mensajes_pg_chat_id');

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('pg_chat_id')->references('id')->on('pg_chats');
            $table->foreign('mensajes_pg_chat_id')->references('id')->on('mensajes_pg_chat');
        });

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {


        Schema::dropIfExists('pg_mensajes_nuevos');

        Schema::dropIfExists('mensajes_pg_chat');

        Schema::dropIfExists('usuarios_pg_chats');

        Schema::dropIfExists('pg_chats');
    }
}
