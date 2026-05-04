<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BadWord extends Model
{
    use HasFactory;
    protected $table="bad_words";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["value"];
}
