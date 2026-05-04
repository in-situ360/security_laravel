<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSubsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('subs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->decimal('price', 10, 2);
            $table->string('stripe')->nullable();
            $table->unsignedInteger('user_type_id')->nullable();
            $table->string('text1')->nullable();
            $table->string('text2')->nullable();
            $table->string('text3')->nullable();
            $table->string('text4')->nullable();
            $table->string('text5')->nullable();
            $table->string('text6')->nullable();
            $table->string('text7')->nullable();
            $table->timestamps();

            $table->foreign('user_type_id')->references('id')->on('user_types')->onDelete('set null')->onUpdate('cascade');
        });


        Schema::table('users', function (Blueprint $table) {
            $table->text('customer_id')->nullable();
            $table->text('stripe')->nullable();
            //$table->text('stripe_id')->nullable();//DECIA EL TERMINAL QUE YA EXISTIA
            $table->unsignedInteger('sub_id')->nullable();
            $table->foreign('sub_id')->references('id')->on('subs')->onDelete('set null')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('subs');
    }
}
