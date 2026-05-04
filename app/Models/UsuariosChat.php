<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsuariosChat extends Model
{
    protected $table="usuarios_chats";
    protected $guarded=['id'];
    public $timestamps=false;

    protected $appends=['theuser'];

    //PARA QUE NOS TRAIGA TODOS LOS DATOS DEL USUARIO
    public function getTheUserAttribute($value){
        $id=$this->user_id;
        $us=User::where('id', $id)->first();

        return $us;
    }
}
