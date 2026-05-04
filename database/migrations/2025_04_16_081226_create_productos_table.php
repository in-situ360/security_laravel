<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('home_adversiting_banners', function (Blueprint $table) {
            $table->increments('id');
            $table->string('image',10000);
            $table->string('url',1000)->nullable();
            $table->string('slogan')->nullable();
            $table->timestamps();
        });

        Schema::create('home_advertised_users', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('image');
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('home_adversiting_banners');
        Schema::dropIfExists('home_advertised-users');
    }
}
