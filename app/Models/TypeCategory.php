<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TypeCategory extends Model
{
    use HasFactory;

    protected $table="type_categories";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["value"];
}
