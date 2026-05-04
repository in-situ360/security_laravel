<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class Folder extends Model
{
    use HasFactory;
    protected $table="folders";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["name","image","project_id","folder_id"];

    protected $appends=['folderimage'];


    


    public function getFolderImageAttribute($value)
    {
        if(!empty($this->attributes['image'])) {
            return url('storage/' . $this->attributes['image']);
        }
        return "";
    }

    
}
