<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNotificationsPermissions extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('notification_permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->boolean('has_ratings')->default(0);
            $table->boolean('has_chat_requests')->default(0);
            $table->boolean('has_chat_requests_accepted')->default(0);
            $table->boolean('has_project_requests')->default(0);
            $table->boolean('has_new_folders')->default(0);
            $table->boolean('has_normal_chats')->default(1);
            $table->boolean('has_project_chats')->default(0);
            $table->boolean('has_project_end_date')->default(0);
            $table->boolean('has_previous_project_end_date')->default(0);
            $table->unsignedInteger('user_id');
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');

        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->string('data')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('notifications', function (Blueprint $table) {
            
            $table->dropColumn("data");
        });

        Schema::dropIfExists('notification_permissions');
    }
}
