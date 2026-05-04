<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobImage extends Model
{
    use HasFactory;

    protected $table="job_images";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $filleable=["job_id","image"];

    protected $appends=["themainimage"];

    public function getTheMainImageAttribute($value)
    {
       
        if(!empty($this->attributes['image'])) {
            return url('storage/' . $this->attributes['image']);
        }
       
    }

    
}
