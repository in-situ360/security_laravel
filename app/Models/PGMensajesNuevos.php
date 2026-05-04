<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PGMensajesNuevos extends Model
{
    use HasFactory;
    protected $table="pg_mensajes_nuevos";
    protected $guarded=['id'];
    public $timestamps=false;
}
