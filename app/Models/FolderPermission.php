<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FolderPermission extends Model
{
    use HasFactory;
    protected $table="folder_permissions";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["folder_id","user_project_id","permission"];

}
