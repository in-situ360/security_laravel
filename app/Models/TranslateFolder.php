<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateFolder extends Model
{
    use HasFactory;
    protected $table="translate-folders";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["name","folder_id","language_code"];
}
