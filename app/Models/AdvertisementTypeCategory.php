<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvertisementTypeCategory extends Model
{
    use HasFactory;

    protected $table="advertisement_type_categories";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["advertisement_id","type_category_id"];


    

}
