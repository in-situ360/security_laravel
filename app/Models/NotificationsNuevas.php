<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationsNuevas extends Model
{
    protected $table="notifications_nuevas";
    protected $guarded=['id'];
    public $timestamps=false;

}
