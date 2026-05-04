<?php

namespace App\Models;

use App\Models\NotificationsNuevas;
use App\Models\UserNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Notifications\Notifiable;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Laravel\Passport\HasApiTokens;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;


class User extends \TCG\Voyager\Models\User implements MustVerifyEmail
{
    use HasApiTokens, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];
    protected $fillable=['name','email','password','role_id','user_type_id','user_verified','gender','surname1','surname2','representativeName','languaje','averageRating','countRatings','sub_id','stripe_id',"stripe","last_sub_id","canCreateProjectCount","hasTrialMonth","conuntryActualSub","project_credits"];


    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $appends=['notificaciones_nuevas','actuallocation','mylabels','completedTask','allmylabels','allmycategories','allmypronouns'];


    protected $dispatchesEvents = [
        'created' => \App\Events\UserCreate::class,
    ];




    //Location

    public function getActualLocationAttribute($value){
       
        $id=$this->id;
        $loc=Location::where('user_id',$id)->where('actual',1)->first();
        return $loc;
    }

    public function getMyLabelsAttribute($value){
       
       
        $id=$this->id;
        $uls=UserLabel::where('user_id', $id)->take(4)->get();
       
        return $uls;
    }
    public function getAllMyLabelsAttribute($value){
       
       
        $id=$this->id;
        $uls=UserLabel::where('user_id', $id)->get();
       
        return $uls;
    }

    public function getAllMyCategoriesAttribute($value){

        $id=$this->id;
        $categories = DB::table('user_type_categories')
            ->join('type_categories', 'user_type_categories.type_category_id', '=', 'type_categories.id')
            ->where('user_type_categories.user_id', $id)
            ->pluck('type_categories.value');

        return $categories;


    }


    public function getAllMyPronounsAttribute($value){
       
       
        $id=$this->id;
        $uls=UserPronoun::where('user_id', $id)->get();
       
        return $uls;
    }


    


    public function getCompletedTaskAttribute($value){
       
       
        $id=$this->id;



        $job=Job::where('user_id', $id)->first();
        $lan=Languaje::where('user_id', $id)->first();
        $loc=Location::where('user_id', $id)->where('actual',1)->first();
        $sn=SocialNetwork::where('user_id', $id)->first();

        $personalDataTask='COMPLETED';        

        $usuario=User::where('id',$id)->first();
        $ul=UserLabel::where('user_id', $id)->first();
        $utc=UserTypeCategory::where('user_id', $id)->first();

        if ($usuario->user_type_id == 2 && (trim($usuario->representativeName) === '' || $usuario->representativeName === null)) {
            $personalDataTask = 'PENDING';
            Log::info('1');
            Log::info('>>>>>');
        }
        else if ($usuario->user_type_id == 1 &&  (trim($usuario->surname1) === '' || $usuario->surname1 === null || trim($usuario->surname2) === '' || $usuario->surname2 === null )) {
            $personalDataTask = 'PENDING';
            Log::info('2');
            Log::info('>>>>>');
        }
        else if ($usuario->birthdate == null) {
            $personalDataTask = 'PENDING';
            Log::info('3');
            Log::info('>>>>>');
        }
        else if ($usuario->birthdate == null) {
            $personalDataTask = 'PENDING';
            Log::info('4');
            Log::info('>>>>>');
        }
        else if ($usuario->price == null || $usuario->price<=0) {
            $personalDataTask = 'PENDING';
            Log::info('5');
            Log::info('>>>>>');
        }
        else if ($usuario->description === null || (trim($usuario->description) === '')) {
            $personalDataTask = 'PENDING';
            Log::info('6');
            Log::info('>>>>>');
        }
        else if($usuario->proffesion=== null || (trim($usuario->proffesion) === '')){
            $personalDataTask = 'PENDING';
            Log::info('7');
            Log::info('>>>>>');
        }
        else if($ul==null){
            $personalDataTask = 'PENDING';
            Log::info('8');
            Log::info('>>>>>');
        }
        else if($utc==null){
            $personalDataTask = 'PENDING';
            Log::info('9');
            Log::info('>>>>>');
        }

        


        
        $jobTask='PENDING';
        $lanTask='PENDING';
        $locTask='PENDING';
        $snTask='PENDING';

        if($job!=null){
           
           
            $jobTask='COMPLETED';
        }

        if($lan!=null){

           
            $lanTask='COMPLETED';
        }

        if($loc!=null){
            $locTask='COMPLETED';
        }

        if($sn!=null){
            $snTask='COMPLETED';
        }

        $resultado = array(
            'jobTask' => $jobTask,
            'lanTask' => $lanTask,
            'locTask' => $locTask,
            'snTask' => $snTask,
            'personalDataTask' => $personalDataTask,
        );

        return $resultado;

    }



    /**
     * Hay que tener la APP_URL del .env correctamente (terminado en /public en local /devxerintel en servidor)
     */
    public function getAvatarAttribute($value)
    {
        if(!empty($this->attributes['avatar'])) {
            return url('storage/' . $this->attributes['avatar']);
        }
        return url('storage/users/default.png');
    }

    public function sendPasswordResetNotification($token)
    {
        if (!$this->provider) //provider se usa en logins sociales
            $this->notify(new ResetPasswordNotification($token));
    }

    public static function addNotificationsToUsers($users, $notification_id){
        foreach ($users as $user){
            UserNotification::create([
                'user_id' => $user->id,
                'notification_id' => $notification_id,
            ]);


            NotificationsNuevas::create([
                'user_id' => $user->id,
                'notification_id' => $notification_id,
            ]);
        }
    }

    public function getNotificacionesNuevasAttribute($value){

        $notificacionesNuevas =  NotificationsNuevas::where('user_id', $this->attributes['id'])->get();

        return count($notificacionesNuevas);

    }




    /**
     * Activa un modelo personalizado para un evento determinado.
     *
     * @param  string  $event
     * @param  string  $method
     * @return mixed|null
     */
    protected function fireCustomModelEvent($event, $method)
    {
        if (! isset($this->dispatchesEvents[$event])) {
            return;
        }

        $result = static::$dispatcher->$method(new $this->dispatchesEvents[$event]($this));

        if (! is_null($result)) {
            return $result;
        }
    }


    public function blocked_users(){
        return $this->belongsToMany(User::class,'blocked_users', 'user_id', 'user_blocked_id');
    }


    public function getSuscriptionAttribute($value){
        $id=$this->sub_id;

        $mysub=null;
        if($id){
            $mysub=Sub::where('id', $id)->first();
            //Log::info('mysub: '.$mysub);
        }

        
        
        return $mysub;
    }

}


