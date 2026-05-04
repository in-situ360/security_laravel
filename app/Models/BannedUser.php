<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BannedUser extends Model
{
    use HasFactory;
    protected $table="banned-users";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["user_id","banned_date"];



    
}
