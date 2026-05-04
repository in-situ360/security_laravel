<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateRating extends Model
{
    use HasFactory;
    protected $table="translate-ratings";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["comment","rating_id","language_code"];
}
