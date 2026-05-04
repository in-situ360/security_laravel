<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chats extends Model
{
    protected $table="chats";
    protected $guarded=['id'];
    protected $appends=['urlImagen'];

    public function getUrlImagenAttribute($value){
        if(isset($this->attributes['imagen']))
            return url('storage/'.$this->attributes['imagen']);
    }

    
}
