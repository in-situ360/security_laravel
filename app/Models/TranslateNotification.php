<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateNotification extends Model
{

    
    use HasFactory;

    protected $table="translate-notifications";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["title","description","notification_id","language_code"];

}
