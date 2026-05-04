<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomeListUser extends Model
{
    use HasFactory;

    protected $table="home_list_users";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["user_id","type_category_id"];
}
