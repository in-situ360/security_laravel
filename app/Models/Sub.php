<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sub extends Model
{
    use HasFactory;
    protected $table="subs";
    protected $guarded=['id'];
    protected $primaryKey="id";



    protected $filleable=["name","price",'stripe','user_type_id','text1','text2','text3','text4','text5','text6','text7','sub_type','stripe_real','order_value'];
    protected $appends=['usertypevalue'];

    


    public function getUserTypeValueAttribute($value){
        $id=$this->user_type_id;
        $usertype=UserType::where('id', $id)->first();

        if($usertype!=null){
            return $usertype->value;
        }
        else{
            return "";
        }

        
    }


    public function getCountrySubByRegion($region)
    {
        return CountrySub::where('sub_id', $this->id)
                         ->where('country', $region)
                         ->first();
    }

}