<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsageTimeScreen extends Model
{
    use HasFactory;

    protected $table="usage_time_screens";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $filleable=["name","seconds"];
}
