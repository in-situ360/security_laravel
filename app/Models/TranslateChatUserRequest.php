<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateChatUserRequest extends Model
{
    use HasFactory;
    protected $table="translate-chat_user_requests";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["message","chat_user_request_id","language_code"];

}
