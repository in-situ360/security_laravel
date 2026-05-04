<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LastSub extends Model
{
    use HasFactory;
    protected $table="last-subs";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["user_id","sub_id"];
}
