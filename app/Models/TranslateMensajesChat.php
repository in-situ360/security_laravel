<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateMensajesChat extends Model
{
    use HasFactory;
    protected $table="translate-mensajes-chats";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["texto","mensaje_chat_id","language_code"];
}
