<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FollowedUser extends Model
{
    use HasFactory;
    protected $table="followed_users";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["user_followed_id","user_id"];
}
