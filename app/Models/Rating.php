<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rating extends Model
{
    use HasFactory;

    protected $table="ratings";
    protected $guarded=['id'];
    protected $primaryKey="id";



    protected $filleable=["user_id","user_valored_id","comment","punctuation"];//para agregamiento en masa o simult
    protected $appends=['uservalored'];

    public function getUserValoredAttribute($value){
       
        $id=$this->user_id;
        $us=User::where('id', $id)->first();
       
        return $us;
    }

}

