<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateTermConditionText extends Model
{
    use HasFactory;
    protected $table="translate_terms_conditions_texts";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["value","language_code"];
}
