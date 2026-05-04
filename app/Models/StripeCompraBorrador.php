<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StripeCompraBorrador extends Model
{
    use HasFactory;
    protected $table="stripe_compra_borrador";
    protected $guarded=['id'];
    protected $primaryKey="id";



    protected $fillable=["stripe_code","type","sub_id","user_id","hasTrial"];
}
