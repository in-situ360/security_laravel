<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrialSub extends Model
{
    use HasFactory;
    protected $table="trial_subs";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["stripe_code","user_id","sub_id"];
}
