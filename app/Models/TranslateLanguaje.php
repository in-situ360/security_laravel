<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateLanguaje extends Model
{
    use HasFactory;
    protected $table="translate-languajes";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["value","languaje_id","language_code"];
}
