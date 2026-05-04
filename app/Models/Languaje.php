<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Languaje extends Model
{
    use HasFactory;


    protected $table="languajes";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $filleable=["user_id","value"];


   
}
