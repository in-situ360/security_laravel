<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatUserRequest extends Model
{
    use HasFactory;
    protected $table="chat_user_requests";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["user_id","user_requested_id","message","created_at"];

     protected $appends=['requestinguser'];

    public function getRequestingUserAttribute($value){
       
        $id=$this->user_id;
        if(\Auth::id() === $this->user_id) {
            $id = $this->user_requested_id;
        }
        $user=User::where('id',$id)->first();
        return $user;
    }

}
