<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Job extends Model
{
    use HasFactory;

    protected $table="jobs2";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $filleable=["user_id"];

    protected $appends=["theimage"];

    public function getTheImageAttribute($value)
    {
       
        if(!empty($this->attributes['image'])) {
            return url('storage/' . $this->attributes['image']);
        }
       
    }

   /* protected $appends=["firstimage"];//poner en minuscules sin guinoes y todo junto(le dice el appends al modelo que te añada algo)



    public function getFirstImageAttribute($value){
       
        $id=$this->id;
        $imageJob=JobImage::where('job_id',$id)->first();
        return $imageJob;
    }*/
}
