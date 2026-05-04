<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserLabel extends Model
{
    use HasFactory;

    protected $table="user_labels";
    protected $guarded=['id'];
    protected $primaryKey="id";



    protected $filleable=["value","user_id"];//para agregamiento en masa o simult


}
