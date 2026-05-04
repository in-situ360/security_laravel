<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateMensajesPnChat extends Model
{
    use HasFactory;
    protected $table="translate-pnmensajes-chats";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["texto","mensaje_pnchat_id","language_code"];
}
