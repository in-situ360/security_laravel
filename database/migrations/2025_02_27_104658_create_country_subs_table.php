<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCountrySubsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('country-subs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('stripe');
            $table->string('country');
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('sub_id');
            $table->foreign('sub_id')->references('id')->on('subs')->onDelete('cascade')->onUpdate('cascade');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('conuntryActualSub')->default('ES');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('country-subs');
    }
}
