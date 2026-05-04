<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SocialNetwork extends Model
{
    use HasFactory;

    protected $table="social_networks";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $filleable=["user_id","type_network","value","name"];

    
}
