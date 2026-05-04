<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppTokens extends Model
{
    protected $table="app_tokens";
    protected $guarded=['id'];

    protected $fillable=["id_usuario","registerToken","platform","idDevice"];
}
