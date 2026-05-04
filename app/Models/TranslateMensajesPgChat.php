<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateMensajesPgChat extends Model
{
    use HasFactory;
    protected $table="translate-pgmensajes-chats";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["texto","mensaje_pgchat_id","language_code"];
}
