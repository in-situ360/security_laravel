<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserTypeCategory extends Model
{
    use HasFactory;

    protected $table="user_type_categories";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["user_id","type_category_id"];
}
