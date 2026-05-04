<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MensajesNuevos extends Model
{
    protected $table="mensajes_nuevos";
    protected $guarded=['id'];
    public $timestamps=false;

}
