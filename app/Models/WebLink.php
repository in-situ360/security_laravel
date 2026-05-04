<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebLink extends Model
{
    use HasFactory;
    protected $table="webLinks";
    protected $guarded=['id'];
    protected $fillable=["user_id","route","value"];

}
