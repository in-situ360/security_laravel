<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CountrySub extends Model
{
    use HasFactory;
    protected $table="country-subs";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["stripe","country","price","sub_id","stripe_real"];

}
