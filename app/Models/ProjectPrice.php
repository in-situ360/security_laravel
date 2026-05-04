<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectPrice extends Model
{
    use HasFactory;
    protected $table="project_prices";
    protected $guarded=['id'];
    protected $primaryKey="id";



    protected $fillable=["price"];//para agregamiento en masa o simult
    
}
