<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PolicyText extends Model
{
    use HasFactory;

    protected $table="policy_texts";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["value"];

}
