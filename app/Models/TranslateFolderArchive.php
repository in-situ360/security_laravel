<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateFolderArchive extends Model
{
    use HasFactory;
    protected $table="translate-folder_archives";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["name","folder_archive_id","language_code"];
}
