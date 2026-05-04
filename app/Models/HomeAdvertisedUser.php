<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomeAdvertisedUser extends Model
{
    use HasFactory;
    protected $table="home_advertised_users";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["user_id","image"];

    protected $appends=['advertisedimage'];

    public function getAdvertisedImageAttribute($value)
    {
        if(!empty($this->attributes['image'])) {
            return url('storage/' . $this->attributes['image']);
        }
        return "";
    }
}
