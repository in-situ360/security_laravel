<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTraduccionFolderArchiveTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('translate-folder_archives', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('language_code');
            $table->unsignedInteger('folder_archive_id');
            $table->timestamps();

            $table->foreign('folder_archive_id')->references('id')->on('folder_archives')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('translate-folder_archives');
    }
}
