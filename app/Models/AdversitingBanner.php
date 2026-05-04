<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdversitingBanner extends Model
{
    use HasFactory;
    protected $table="adversiting_banners";
    protected $guarded=['id'];
    protected $primaryKey="id";



    protected $filleable=["image","url","slogan","type_category_id"];//para agregamiento en masa o simult

    protected $appends=['urlImage'];


    public function getUrlImageAttribute($value){
        if(isset($this->attributes['image']))
            return url('storage/'.$this->attributes['image']);
    }
}
