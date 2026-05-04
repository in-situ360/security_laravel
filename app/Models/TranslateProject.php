<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateProject extends Model
{
    use HasFactory;

    protected $table="translate-projects";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["name_project","description","project_id","language_code"];

   // protected $appends=['folderimage'];



    /*
    Schema::create('translate-projects', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name_project');
            $table->string('description');
            $table->string('language_code');
            $table->unsignedInteger('project_id');
            $table->timestamps();

            $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade')->onUpdate('cascade');
        });
    */
}
