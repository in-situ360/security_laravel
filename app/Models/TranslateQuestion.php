<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateQuestion extends Model
{
    use HasFactory;
    protected $table="translate-questions";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["question","answer","frequently_question_id","language_code"];

}
