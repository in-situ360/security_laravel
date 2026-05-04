<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;

use Illuminate\Support\Facades\File;
use \Illuminate\Support\Str;
use App\Models\User;
use App\Models\Sub;
use App\Models\UserType;
use App\Models\TypeCategory;
use App\Models\UserLabel;
use App\Models\UserTypeCategory;





class UserBreadController extends Controller
{



    public function obtenerDatosUsuarioParaCrear(Request $request){

        //Log::info('HA LLEGADOOOO');
        //dd('HA LLEGADO');

        //$data = $request->all();
       // Log::info('---------');
       // Log::info($data );
       // Log::info('---------');

        $losTiposDeUsuarios=UserType::distinct()->pluck('id','value');

        $lasSubs=Sub::pluck('id','name');
        
        Log::info($lasSubs);
        Log::info(">>>>>><<<<<<");


        $data = [
            'losTiposDeUsuarios'=>$losTiposDeUsuarios,
            'lasSubs'=>$lasSubs,
            
        ];

        //Log::info($data);
        return $data;
    
    }

    public function obtenerDatosUsuarioParaEditar(Request $request){

        $usuario=User::where('id',$request->id)->first();
        $theusertype=1;
        $thesub=1;
        $theGender=1;
        $theprice=null;
        $thesurname1=null;
        $thesurname2=null;
        $therepresentativeName=null;
        if($usuario->user_type_id!=null){
            $theusertype=$usuario->user_type_id;
        }
        if($usuario->sub_id!=null){
            $thesub=$usuario->sub_id;
        }
        if($usuario->price!=null){
            $theprice=$usuario->price;
        }

        if($usuario->surname1!=null){
            $thesurname1=$usuario->surname1;
        }

        if($usuario->surname2!=null){
            $thesurname2=$usuario->surname2;
        }

        if($usuario->gender!=null){
            $theGender=$usuario->gender;
        }

        if($usuario->representativeName!=null){
            $therepresentativeName=$usuario->representativeName;
        }

        $actualuserType=UserType::where('id',$usuario->user_type_id)->pluck('id','value');
        Log::info($actualuserType);
        $noactualuserType=UserType::where('id','!=',$usuario->user_type_id)->pluck('id','value');
        $losTiposDeUsuarios = array_merge($actualuserType->toArray(),$noactualuserType->toArray());

        $actualSub=Sub::where('id',$usuario->sub_id)->pluck('id','name');
        Log::info($actualSub);
        $noactualSub=Sub::where('id','!=',$usuario->sub_id)->pluck('id','name');
        $lasSubs = array_merge($actualSub->toArray(),$noactualSub->toArray());
        
        $data = [
            'losTiposDeUsuarios'=>$losTiposDeUsuarios,
            'actualuserType'=>$theusertype,
            'lasSubs'=>$lasSubs,
            'actualSub'=>$thesub,
            'theprice'=>$theprice,
            'thesurname1'=>$thesurname1,
            'thesurname2'=>$thesurname2,
            'therepresentativeName'=>$therepresentativeName,
            'hideuser'=>$usuario->hide_my_user,
            'theproffesion'=>$usuario->proffesion,
            'thedescription'=>$usuario->description,
            'thedate'=>$usuario->birthdate,
            //'verification'=>$usuario->user_verified,
            'gender'=>$theGender,
            
           // 'noactualuserType'=>$noactualuserType,
        ];

        //Log::info($data);
        return $data;

    }




   

}
