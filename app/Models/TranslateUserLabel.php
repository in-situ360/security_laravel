<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateUserLabel extends Model
{
    use HasFactory;
    protected $table="translate-user-labels";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["value","user_label_id","language_code"];
}
