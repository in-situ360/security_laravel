<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PNMensajesNuevos extends Model
{
    use HasFactory;
    protected $table="pn_mensajes_nuevos";
    protected $guarded=['id'];
    public $timestamps=false;
}
