<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FrequentlyQuestion extends Model
{
    use HasFactory;
    protected $table="frequently-questions";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["question","answer"];
}
