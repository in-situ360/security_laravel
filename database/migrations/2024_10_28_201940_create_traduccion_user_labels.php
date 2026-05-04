<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTraduccionUserLabels extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('translate-user-labels', function (Blueprint $table) {
            $table->increments('id');
            $table->string('value');
            $table->string('language_code');
            $table->unsignedInteger('user_label_id');
            $table->timestamps();

            $table->foreign('user_label_id')->references('id')->on('user_labels')->onDelete('cascade')->onUpdate('cascade');
        
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('translate-user-labels');
    }
}
