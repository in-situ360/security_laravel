<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AñadirSubprebia extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {


       Schema::create('last-subs', function (Blueprint $table) {
            $table->increments('id');    
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            $table->unsignedInteger('sub_id');
            $table->foreign('sub_id')->references('id')->on('subs')->onDelete('cascade')->onUpdate('cascade');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('last_sub_id')->nullable();
            $table->foreign('last_sub_id')->references('id')->on('last-subs')->onDelete('set null')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
