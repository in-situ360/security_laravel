<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\FolderPermission;

class UserProject extends Model
{
    use HasFactory;

    protected $table="user_projects";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["user_id","project_id","state","is_admin"];

    

public function getPermissionForFolder($folderId)
{
    $folderPermission = FolderPermission::where('folder_id', $folderId)
        ->where('user_project_id', $this->id)
        ->first();

    return $folderPermission ? $folderPermission->permission : 1;
}
}
