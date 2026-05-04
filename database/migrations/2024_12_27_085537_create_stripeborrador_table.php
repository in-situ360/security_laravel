<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStripeborradorTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('stripe_compra_borrador', function (Blueprint $table) {
            $table->increments('id');
            $table->string('stripe_code')->nullable();
            $table->string('type')->nullable();
            $table->unsignedInteger('user_id')->nullable();
            $table->unsignedInteger('sub_id')->nullable();
            //$table->unsignedInteger('pack_id')->nullable();
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('sub_id')->references('id')->on('subs')->onDelete('cascade')->onUpdate('cascade');
            //$table->foreign('pack_id')->references('id')->on('featured_packs')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('stripe_compra_borrador');
    }
}
