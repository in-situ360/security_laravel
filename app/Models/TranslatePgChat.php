<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslatePgChat extends Model
{
    use HasFactory;
    protected $table="translate-pg-chats";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["nombre","pg_chat_id","language_code"];

}
