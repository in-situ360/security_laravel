<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvertisementParameter extends Model
{
    use HasFactory;
    protected $table="advertisement_parameters";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["time_price","click_price"];


}
