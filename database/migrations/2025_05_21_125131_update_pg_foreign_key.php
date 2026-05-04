<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdatePgForeignKey extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
         // 🔁 NOTIFICACIONES: pg_mensajes_nuevos → mensajes_pg_chat y users
        Schema::table('pg_mensajes_nuevos', function (Blueprint $table) {
            // Eliminar claves actuales (asegúrate de usar los nombres correctos si son distintos)
            $table->dropForeign(['mensajes_pg_chat_id']);
            $table->dropForeign(['user_id']);

            // Agregar nuevas con ON DELETE CASCADE
            $table->foreign('mensajes_pg_chat_id')
                ->references('id')->on('mensajes_pg_chat')
                ->onDelete('cascade');

            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade');
        });

        // 🔁 MENSAJES: mensajes_pg_chat → usuarios_pg_chats o users/pg_chats
        Schema::table('mensajes_pg_chat', function (Blueprint $table) {
            // Asegúrate de que estos campos existan como foreign keys
            $table->dropForeign(['user_id']);
            $table->dropForeign(['pg_chat_id']);

            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade');

            $table->foreign('pg_chat_id')
                ->references('id')->on('pg_chats')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('pg_mensajes_nuevos', function (Blueprint $table) {
            $table->dropForeign(['mensajes_pg_chat_id']);
            $table->dropForeign(['user_id']);

            // Restaurar sin ON DELETE CASCADE si es necesario
            $table->foreign('mensajes_pg_chat_id')
                ->references('id')->on('mensajes_pg_chat');

            $table->foreign('user_id')
                ->references('id')->on('users');
        });

        Schema::table('mensajes_pg_chat', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['pg_chat_id']);

            $table->foreign('user_id')
                ->references('id')->on('users');

            $table->foreign('pg_chat_id')
                ->references('id')->on('pg_chats');
        });
    }
}
