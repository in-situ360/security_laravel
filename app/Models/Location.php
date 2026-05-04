<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    protected $table="locations";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $filleable=["user_id","actual","value","lat","lng"];
}
