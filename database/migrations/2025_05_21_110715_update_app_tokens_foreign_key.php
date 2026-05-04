<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateAppTokensForeignKey extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
         Schema::table('app_tokens', function (Blueprint $table) {
            // Eliminar clave foránea actual (asegúrate de tener el nombre correcto)
            $table->dropForeign(['id_usuario']);

            // Crear la clave foránea con ON DELETE CASCADE
            $table->foreign('id_usuario')
                ->references('id')
                ->on('users')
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
        Schema::table('app_tokens', function (Blueprint $table) {
            $table->dropForeign(['id_usuario']);
            $table->foreign('id_usuario')
                ->references('id')
                ->on('users');
        });
    }
}
