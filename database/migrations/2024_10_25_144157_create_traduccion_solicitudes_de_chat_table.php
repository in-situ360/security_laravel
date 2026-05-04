<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTraduccionSolicitudesDeChatTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('translate-chat_user_requests', function (Blueprint $table) {
            $table->increments('id');
            $table->string('message');
            $table->string('language_code');
            $table->unsignedInteger('chat_user_request_id');
            $table->timestamps();

            $table->foreign('chat_user_request_id')->references('id')->on('chat_user_requests')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('translate-chat_user_requests');
    }
}
