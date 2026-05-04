<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Notification extends Model
{

    use HasFactory;

    protected $table="notifications";
    protected $guarded=['id'];

    protected $filleable=["title","description","data","user_id"];

}
