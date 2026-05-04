<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PNChats extends Model
{
    use HasFactory;
    protected $table="pn_chats";
    protected $guarded=['id'];
    protected $fillable=["project_id","imagen","nombre"];

    protected $appends=['urlImagen'];

    public function getUrlImagenAttribute($value){
        if(isset($this->attributes['imagen']))
            return url('storage/'.$this->attributes['imagen']);
    }
}
