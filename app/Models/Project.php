<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class Project extends Model
{
    use HasFactory;
    protected $table="projects";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["name_project","image","name_project","keyCode","user_creator_id","end_date","state","description","ending_notificable","near_ending_notificable","from_project_credits"];

    protected $appends=['creator','projectimage','verifiedUsers'];


    public function getCreatorAttribute($value){
       
        $id=$this->user_creator_id;
        $creator=User::where('id', $id)->first();
       
        return $creator;
    }


    public function getProjectImageAttribute($value)
    {
        if(!empty($this->attributes['image'])) {
            return url('storage/' . $this->attributes['image']);
        }
        return "";
    }

    

    public function getVerifiedUsersAttribute($value){
       
        $id=$this->id;
        $userids=UserProject::where('project_id',$id)->where('state','!=',1)->pluck('user_id')->toArray();
        $users=User::whereIn('id', $userids)->get();
       
        return $users;
    }


    public function creator()
    {
        return $this->belongsTo(User::class, 'user_creator_id');
    }

    public function userProjects()
    {
        return $this->hasMany(UserProject::class, 'project_id');
    }
}
