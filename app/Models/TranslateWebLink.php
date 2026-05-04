<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateWebLink extends Model
{
    use HasFactory;
    protected $table="translate-webLinks";
    protected $guarded=['id'];
    protected $fillable=["webLink_id","value","language_code"];
}
