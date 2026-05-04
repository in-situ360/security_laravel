<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class UserNotification extends Pivot
{
    protected $table="user_notification";
    protected $guarded=['id'];
}
