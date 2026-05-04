<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslateSub extends Model
{
    use HasFactory;
    protected $table="translate-subs";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["language_code","name","sub_id","text1","text2","text3","text4","text5","text6","text7"];

}
