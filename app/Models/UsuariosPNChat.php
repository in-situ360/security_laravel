<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsuariosPNChat extends Model
{
    use HasFactory;
    protected $table="usuarios_pn_chats";
    protected $guarded=['id'];
    protected $fillable=["user_id","pn_chat_id"];

    

    protected $appends=['theuser'];

    //PARA QUE NOS TRAIGA TODOS LOS DATOS DEL USUARIO
    public function getTheUserAttribute($value){
        $id=$this->user_id;
        $us=User::where('id', $id)->first();

        return $us;
    }
}
