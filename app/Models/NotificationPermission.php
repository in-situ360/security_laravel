<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationPermission extends Model
{
    use HasFactory;

    protected $table="notification_permissions";
    protected $guarded=['id'];

    protected $filleable=["has_ratings","has_chat_requests","has_chat_requests_accepted","has_project_requests","has_new_folders","has_normal_chats","has_project_chats","has_project_end_date","has_previous_project_end_date","user_id"];

    

}
