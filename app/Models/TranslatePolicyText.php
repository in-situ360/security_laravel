<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslatePolicyText extends Model
{
    use HasFactory;

     protected $table="translate_policy_texts";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["value","language_code"];
}
