<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateLocation extends Model
{
    use HasFactory;
    protected $table="translate-locations";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["value","location_id","language_code"];
}


