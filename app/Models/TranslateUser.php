<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateUser extends Model
{
    use HasFactory;

    protected $table="translate-users";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["description","proffesion","user_id","language_code"];
}
