<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Trialsubs extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('stripe_compra_borrador', function (Blueprint $table) {
            $table->boolean('hasTrial')->default(false);
        });


        Schema::create('trial_subs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('stripe_code');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('sub_id');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('sub_id')->references('id')->on('subs')->onDelete('cascade')->onUpdate('cascade');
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
