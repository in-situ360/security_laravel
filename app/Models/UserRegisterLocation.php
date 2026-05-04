<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserRegisterLocation extends Model
{
    use HasFactory;
    protected $table="user-register-locations";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["user_id","lat","lng"];
}
