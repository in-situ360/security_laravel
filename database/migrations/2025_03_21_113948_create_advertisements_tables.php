<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdvertisementsTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('advertisements', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('archive');
            $table->decimal('price', 10, 8);
            $table->boolean('paid');
            $table->boolean('finished')->default(false);
            $table->integer('duration');
            $table->string('location')->nullable();
            $table->decimal('lat', 10, 8)->nullable();
            $table->decimal('lng', 11, 8)->nullable();
            $table->integer('km');
            $table->integer('gender')->nullable();
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            
        });


        Schema::create('advertisement_type_categories', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('advertisement_id')->nullable();
            $table->foreign('advertisement_id')->references('id')->on('advertisements')->onDelete('cascade')->onUpdate('cascade');

            $table->unsignedInteger('type_category_id')->nullable();
            $table->foreign('type_category_id')->references('id')->on('type_categories')->onDelete('cascade')->onUpdate('cascade');


            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('advertisement_type_categories');
        Schema::dropIfExists('advertisements');
    }
}
