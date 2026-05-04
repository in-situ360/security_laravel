<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TermConditionText extends Model
{
    use HasFactory;

    protected $table="terms_conditions_texts";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["value"];
}
