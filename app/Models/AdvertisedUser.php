<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvertisedUser extends Model
{
    use HasFactory;
    protected $table="advertised-users";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["user_id","image","type_category_id"];

    protected $appends=['advertisedimage'];

    public function getAdvertisedImageAttribute($value)
    {
        if(!empty($this->attributes['image'])) {
            return url('storage/' . $this->attributes['image']);
        }
        return "";
    }
}
