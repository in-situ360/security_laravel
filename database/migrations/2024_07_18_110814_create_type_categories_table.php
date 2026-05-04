<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTypeCategoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('type_categories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('value')->nullable();
            $table->timestamps();
        });

        Schema::create('user_labels', function (Blueprint $table) {
            $table->increments('id');
            $table->string('value')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->date('birthdate')->nullable();
            $table->string('proffesion')->nullable();
            $table->integer('price')->nullable();
            $table->string('description')->nullable();
            
            
            $table->unsignedInteger('type_category_id')->nullable();
            $table->foreign('type_category_id')->references('id')->on('type_categories')->onDelete('set null')->onUpdate('cascade');

            $table->unsignedInteger('user_label_id')->nullable();
            $table->foreign('user_label_id')->references('id')->on('user_labels')->onDelete('set null')->onUpdate('cascade');

        });


    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {


        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['user_label_id']);
            $table->dropForeign(['type_category_id']);
            $table->dropColumn("user_label_id");
            $table->dropColumn("type_category_id");
            $table->dropColumn('birthdate');
            $table->dropColumn('proffesion');
            $table->dropColumn('price');
            $table->dropColumn('description');
           

        });


        Schema::dropIfExists('type_categories');
        Schema::dropIfExists('user_labels');
    }
}
