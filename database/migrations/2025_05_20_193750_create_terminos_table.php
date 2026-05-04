<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTerminosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        
        Schema::create('terms_conditions_texts', function (Blueprint $table) {
            $table->increments('id');
            $table->longText('value');
            $table->timestamps();
        });


        Schema::create('translate_terms_conditions_texts', function (Blueprint $table) {
            $table->increments('id');
            $table->string('language_code');
            $table->longText('value');
            
            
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
        Schema::dropIfExists('translate_terms_conditions_texts');
        Schema::dropIfExists('terms_conditions_texts');
    }
}
