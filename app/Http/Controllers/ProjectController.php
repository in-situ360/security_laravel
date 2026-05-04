<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Project;
use App\Models\UserProject;
use App\Models\Folder;
use App\Models\PNChats;
use App\Models\UsuariosPNChat;

use App\Models\FolderPermission;
use App\Models\PGChats;
use App\Models\UsuariosPGChat;

use App\Models\FollowedUser;
use Illuminate\Support\Facades\Storage;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use App\Models\Location;
use App\Models\UserRegisterLocation;
use Illuminate\Support\Facades\Log;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Http\Controllers\Api\NotificationsNuevasController;

use App\Http\Controllers\TranslationsController; 


use Carbon\Carbon;

use App\Http\Controllers\Controller;

use App\Models\BlockedUser;


use App\Models\UserLabel;
use App\Models\TypeCategory;
use App\Models\UserTypeCategory;

use App\Models\TranslateProject;

use App\Jobs\SendProjectNotification;
use App\Jobs\TranslateProjectJob;
use App\Jobs\TranslateUpdateProjectJob;


class ProjectController extends Controller
{



    public function getImagenBase64Attribute($rute)
    {
        // Asignar ruta de ejemplo si $rute está vacío
       // $rutaEjemplo = $rute ? $rute : "projects/0926202408193866f4fcfaa91e1.jpeg";
       $rutaEjemplo = $rute;

        // Verificar que el archivo esté en la ruta correcta
        $storagePath = str_replace('storage/', '', $rutaEjemplo); // Quitar 'storage/' si está presente
        $fullPath = storage_path('app/public/' . $storagePath); // Obtener la ruta completa del archivo

        // Verificar que el archivo exista
        if (file_exists($fullPath)) {
            $fileContent = file_get_contents($fullPath);

            // Obtener el tipo MIME del archivo
            $mimeType = mime_content_type($fullPath);

            // Verificar que sea una imagen (puedes ajustar los tipos MIME según sea necesario)
            $imageMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (in_array($mimeType, $imageMimeTypes)) {
                // Codificar la imagen en base64
                $base64 = base64_encode($fileContent);

                // Retornar el string base64 con el tipo de contenido MIME
                return $base64;
            } else {
                return null; // No es un tipo de imagen soportado
            }
        } else {
            return null; // Archivo no encontrado
        }
    }




    public function obtainProject(Request $request){

       $user=User::where('id',Auth::id())->first();
       

        Log::info($request->all());
        $project=Project::where('id',$request->projectId)->first();


        if($project!=null){
            $userCreator=User::where('id',$project->user_creator_id)->first();

            $isCreator = $project->user_creator_id == $user->id;
            $isVerifiedUser = $project->verifiedUsers->pluck('id')->contains($user->id);

            $isAdmin = false;
            $userProjects = $project->userProjects;
            if ($userProjects) {
                $isAdmin = $userProjects->where('user_id', $user->id)
                                        ->where('state', true)
                                        ->pluck('is_admin')
                                        ->contains(true);
            } 
            $project->isCreator=$isCreator;
            $project->isVerifiedUser=$isVerifiedUser;
            $project->isAdmin=$isAdmin;
            $project->miSub=$userCreator->sub_id;

            //Control de fecha
            $today = Carbon::now()->startOfDay();
            $endDate = Carbon::parse($project->end_date)->startOfDay();
            $project->isProjectActive = $endDate->greaterThanOrEqualTo($today);

            if($request->language_code!='en'){
                $translationsController = new TranslationsController();

                $translation = $translationsController->obtainTranslateProject($project, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        if (isset($translation['name'])) {
                            $project->name_project = $translation['name'];
                        }
            
                        // Asignar la traducción de la descripción si existe
                        if (isset($translation['description'])) {
                            $project->description = $translation['description'];
                        }
                    }

                    

                    $userCreator=User::where('id',$project->user_creator_id)->first();

                    //_----------------------------

                    $translation = $translationsController->obtainTranslateDescription($userCreator,$request->language_code);
                    Log::info($translation);
                    Log::info(">>>>>>>>>>>");
                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        $userCreator->description = $translation['description'];
                        $userCreator->proffesion = $translation['proffesion'];
                    }

                    $uls=UserLabel::where('user_id', $userCreator->id)->take(4)->get();
                    Log::info("antes de traducir UserLabel");

                    foreach ($uls as $ul) {
                        $translation = $translationsController->obtainTranslateUserLabel($ul, $request->language_code);
                        if (!empty($translation)) {
                            // Asignar la traducción de nombre si existe
                            $ul->value = $translation['value'];
                        }
                    }
                    $userCreator->translateUserLabels=$uls;

                    $project->translateUserCreator=$userCreator;

                    //-----------------------------

            }

            //obtengo las 3 primeras carpetas
            $folders=Folder::where('project_id',$project->id)->orderBy('id', 'asc')->limit(3)->get();

            $project->folders=$folders;


            //obtengo chat que tiene el usuario con los miembros del proyecto
            $pnccc=new ProjectNormalChatsController();
            $project->chats=$pnccc->obtainFirstsProjectChats($request);



            if($request->withBase64==true && $project->image!=null){
                //consigo el base64 de la imagen de fondo
                $project->base64Image=$this->getImagenBase64Attribute($project->image);
            
            }
            


            
        }
        return $project;

    }

    public function obtainUserCreateProjects(Request $request){
       

        Log::info($request);
        Log::info(Auth::id());
        $projects=[];
        $projects = Project::query();
        $projects=$projects->where('user_creator_id', Auth::id());

        //if($request->state!=0){
          //  $projects=$projects->where('state', $request->state);

        //}

        if($request->has('filtName') && $request->filtName != ""){
            $projects = $projects->where('name_project', 'like', '%' . $request->filtName . '%');
        }
        
            
        $projects = $projects->orderBy('created_at', 'desc');
        $projectsIds=$projects->whereNotIn('id', $request->projectsIds)->orderBy('id', 'desc')->limit(4)->pluck('id');
        $projects=$projects->whereNotIn('id', $request->projectsIds)->orderBy('id', 'desc')->limit(4)->get();


        if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            
            foreach ($projects as $project) {
                
                $translation = $translationsController->obtainTranslateProject($project, $request->language_code);

                if (!empty($translation)) {
                    // Asignar la traducción de nombre si existe
                    if (isset($translation['name'])) {
                        $project->name_project = $translation['name'];
                    }
        
                    // Asignar la traducción de la descripción si existe
                    if (isset($translation['description'])) {
                        $project->description = $translation['description'];
                    }
                }
            }

        }
        

        $resultado = array(
            'projects' => $projects,
            'projectsIds' => $projectsIds
        );

        return $resultado;
    }



    public function obtainProjectsAddedToUser(Request $request){
        Log::info('obtainProjectsAddedToUser>>>>>>>>>>>>>>');
        Log::info($request->all());

        
        // IDS DE PROYECTOS ASOCIADOS A ESTE USUARIO
        $ups = UserProject::where('user_id', Auth::id())
            ->orderBy('project_id', 'asc')
            ->pluck('project_id')
            ->toArray();
    
        // Crear la consulta de proyectos, excluyendo aquellos cuyo creador haya bloqueado al usuario actual o viceversa
        $projectsQuery = Project::whereIn('projects.id', $ups) // Cambiar `id` por `projects.id`
            ->whereNotIn('user_creator_id', function($query) {
                $query->select('user_id')
                    ->from('blocked_users')
                    ->where('user_blocked_id', Auth::id());
            })
            ->whereNotIn('user_creator_id', function($query) {
                $query->select('user_blocked_id')
                    ->from('blocked_users')
                    ->where('user_id', Auth::id());
            });
    
        if ($request->has('filtName') && $request->filtName != "") {
            $projectsQuery = $projectsQuery->where('name_project', 'like', '%' . $request->filtName . '%');
        }
    
       // if ($request->has('state') && $request->state != 0) {
         //   $projectsQuery = $projectsQuery->where('state', $request->state);
        //}
    
        if (!empty($request->projectsIds)) {
            $projectsQuery = $projectsQuery->whereNotIn('projects.id', $request->projectsIds); // Cambiar `id` por `projects.id`
        }
    
        // Incorporar cálculo de distancia usando la fórmula de Haversine
       /* $projectsQuery = $projectsQuery->join('locations', 'projects.user_creator_id', '=', 'locations.user_id')
            ->select('projects.*', 'locations.lat', 'locations.lng')
            ->selectRaw("(6371 * acos(cos(radians(?)) * cos(radians(locations.lat)) 
                    * cos(radians(locations.lng) - radians(?)) 
                    + sin(radians(?)) * sin(radians(locations.lat)))) AS distance", 
                    [$currentLat, $currentLng, $currentLat])
            ->where('locations.actual', 1) // Considerar solo ubicaciones actuales de los creadores
            ->orderBy('distance', 'asc'); // Ordenar por distancia
    */
        $projectsQuery = $projectsQuery->orderBy('created_at', 'desc');
        // Limitar los resultados y obtener los datos
        $projectsIds = $projectsQuery->limit(4)->pluck('projects.id'); // Cambiar `id` por `projects.id`
        $projects = $projectsQuery->limit(4)->get();


        if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            
            foreach ($projects as $project) {
                
                $translation = $translationsController->obtainTranslateProject($project, $request->language_code);

                if (!empty($translation)) {
                    // Asignar la traducción de nombre si existe
                    if (isset($translation['name'])) {
                        $project->name_project = $translation['name'];
                    }
        
                    // Asignar la traducción de la descripción si existe
                    if (isset($translation['description'])) {
                        $project->description = $translation['description'];
                    }
                }
            }

        }
    
        $resultado = [
            'projects' => $projects,
            'projectsIds' => $projectsIds
        ];
    
        return $resultado;
    }
    
    


    public function obtainProjectsAddedToUserOLD(Request $request){
        Log::info('obtainProjectsAddedToUser>>>>>>>>>>>>>>');
        Log::info($request->all());
       
    
       //IDS DE PROYECTOS ASOCIADOS A ESTE USUARIO
        $ups = UserProject::where('user_id', Auth::id())
        ->orderBy('project_id', 'asc')
        ->pluck('project_id')
        ->toArray();
    
        $projectsQuery = Project::query();
        //$projectsQuery = $projectsQuery->whereIn('id', $ups)/*->get()*/;


        // Crear la consulta de proyectos, excluyendo aquellos cuyo creador haya bloqueado al usuario actual o viceversa
        $projectsQuery = Project::whereIn('id', $ups)
        ->whereNotIn('user_creator_id', function($query) {
            $query->select('user_id')
                ->from('blocked_users')
                ->where('user_blocked_id', Auth::id()); // Creador ha bloqueado al usuario actual
        })
        ->whereNotIn('user_creator_id', function($query) {
            $query->select('user_blocked_id')
                ->from('blocked_users')
                ->where('user_id', Auth::id()); // Usuario actual ha bloqueado al creador
        });

        if($request->has('filtName') && $request->filtName != ""){
            $projectsQuery = $projectsQuery->where('name_project', 'like', '%' . $request->filtName . '%');
        }

        if ($request->has('state') && $request->state != 0) {
            $projectsQuery = $projectsQuery->where('state', $request->state);
        }
    
       
        if (!empty($request->projectsIds)) {
            $projectsQuery = $projectsQuery->whereNotIn('id', $request->projectsIds);
            
        }
    
        
        $projectsIds = $projectsQuery->orderBy('id', 'asc')->limit(4)->pluck('id');
        $projects = $projectsQuery->orderBy('id', 'asc')->limit(4)->get();


       /* if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            
            foreach ($projects as $project) {
                
                $translation = $translationsController->obtainTranslateProject($project, $request->language_code);

                if (!empty($translation)) {
                    // Asignar la traducción de nombre si existe
                    if (isset($translation['name'])) {
                        $project->name_project = $translation['name'];
                    }
        
                    // Asignar la traducción de la descripción si existe
                    if (isset($translation['description'])) {
                        $project->description = $translation['description'];
                    }
                }
            }

        }*/

        $resultado = [
            'projects' => $projects,
            'projectsIds' => $projectsIds
        ];
        
        return $resultado;
        
        }

    public function declineUserProject(Request $request){
        Log::info($request);
        Log::info($request->projectId);
        Log::info(Auth::id());

        $usuarioData=User::where('id',Auth::id())->first();
        if($usuarioData->sub_id==null){
            $resultado = [
                'state' => 'WITHOUTSUB',
            ];
            
            return $resultado;

        }

        $up=UserProject::where('user_id',Auth::id())->where('project_id',$request->projectId)->first();
        if($up==null){
            $resultado = [
                'state' => 'NOT EXIST',
            ];
            
            return $resultado;

        }
        else{

            $up->delete();
            $resultado = [
                'state' => 'DECLINED',
            ];
            
            return $resultado;

        }

        

    }


    public function acceptProject(Request $request){
        Log::info($request);
        Log::info($request->projectId);
        Log::info($request->keyCode);
        Log::info(Auth::id());
        $usuarioData=User::where('id',Auth::id())->first();
        if($usuarioData->sub_id==null){
            $resultado = [
                'state' => 'WITHOUTSUB',
            ];
            
            return $resultado;

        }

        $project=Project::where('id',$request->projectId)->first();
        if($project==null){
            $resultado = [
                'state' => 'PROJECT NOT EXIST',
            ];
            
            return $resultado;

        }
        $up=UserProject::where('user_id',Auth::id())->where('project_id',$request->projectId)->first();
        if($up==null){
            $resultado = [
                'state' => 'RELATION NOT EXIST',
            ];
            
            return $resultado;

        }
        else{
            if($project->keyCode!=null){
                $up->state=2;

            }
            else if($project->keyCode==$request->keyCode){
                $up->state=2;
            }
            else{
                $resultado = [
                    'state' => 'KEYCODE INCORRECT',
                ];
                
                return $resultado;
            }
            
            $up->save();

            //creo chat con el creador del proyecto

           /* $thechat=PNChats::create([
                "nombre"=>'chat de usuarios-'.Auth::id().'-'.$project->user_creator_id,
                "project_id"=>$project->id,
            ]);
            $thechat->save();
            Log::info($thechat);

            $uschat=UsuariosPNChat::create([
                "user_id"=>$project->user_creator_id,
                "pn_chat_id"=>$thechat->id,
            ]);
            $uschat->save();
    
            $uschat=UsuariosPNChat::create([
                "user_id"=>Auth::id(),
                "pn_chat_id"=>$thechat->id,
            ]);
            $uschat->save();
*/

            //creo chats con el reto de usuarios verificados
/*
            $otrosUsuariosVerificados=UserProject::where('project_id',$project->id)->where('user_id','!=',Auth::id())->where('state',2)->get();
            foreach ($otrosUsuariosVerificados as $u) {


                $thechat=PNChats::create([
                    "nombre"=>'chat de usuarios-'.Auth::id().'-'.$u->user_id,
                    "project_id"=>$project->id,
                ]);
                $thechat->save();
                Log::info($thechat);
    
                $uschat=UsuariosPNChat::create([
                    "user_id"=>$u->user_id,
                    "pn_chat_id"=>$thechat->id,
                ]);
                $uschat->save();
        
                $uschat=UsuariosPNChat::create([
                    "user_id"=>Auth::id(),
                    "pn_chat_id"=>$thechat->id,
                ]);
                $uschat->save();


            }
                */
            //------

            $resultado = [
                'state' => 'ACCEPTED',
            ];
            
            return $resultado;

        }

        

    }




    public function createProject(Request $request){


        $user=User::where('id',Auth::id())->first();
        if($user->sub_id==null || ($user->sub_id!=3 && $user->sub_id!=6)){

            if($user->project_credits==0){
                $resultado = [
                    'state' => 'NOTALLOWED',
                    'newProject'=>null,
                ];
                return $resultado;
            }
            
        }


        //$producto['traduccion'] = TraduccionProducto::where('producto_id', $producto['id'])->where('language_code', $language_code)->first();
        Log::info($request->all());
        $path=null;

        //compruebo si ya hay un proyecto con ese nombre
        $project=Project::where('name_project',$request->name)->where('user_creator_id',Auth::id())->first();



        if($project==null){

            if ($request->get('avatar') && !Str::startsWith($request->get('avatar'), 'http')) {
                
                Log::info('ENTRO EN AVATAR FUNCTION');


                $img = $request->get('avatar');
                $img = str_replace('data:image/jpeg;base64,', '', $img);
                $img = str_replace(' ', '+', $img);
                $img = base64_decode($img);
                $imageName = date('mdYHis') . uniqid() . '.jpeg';
                Storage::disk('public')->put('projects/' . $imageName, $img);
                $path = "projects/" . $imageName;

                Log::info($path);
                //$user->avatar=$path;
                //$request->merge(['avatar' => $path]);

                // compress and optimize uploaded image
                // the compressed image overwrites automatically the original image path

                $fullAvatarPath = Storage::url($path);

                if(file_exists($fullAvatarPath)) {
                    $this->compressImage($fullAvatarPath, $fullAvatarPath, config('app.compressed_images_quality'));
                }
            }

            Log::info("------- KEY CODE ----------");
            $theKey=null;
            if($request->keyCode){
                Log::info("ENTRO");
                $theKey=$request->keyCode;

            }

            Log::info($theKey);

            $fromProjectCredits=0;
            if($user->project_credits>=1){
                $fromProjectCredits=1;
            }

            Log::info("------- FIN KEY CODE ----------");
            $nuevo=Project::create([
                "name_project"=>$request->name,
                "description"=>$request->description,
                "image"=>$path,
                "keyCode"=>$theKey,
                "end_date"=>$request->dateEnd,
                "user_creator_id"=>Auth::id(),
                "state"=>1,
                "from_project_credits"=>$fromProjectCredits


            ]);
        
            $nuevo->save();



            


            if($user->project_credits>=1){
                $user->project_credits=$user->project_credits-1;
                $user->save();
            }

            $resultado = [
                'state' => 'CREATED',
                'newProject'=>$nuevo,
            ];


            if($request->language_code!='en'){
                $translationsController = new TranslationsController();

                // Llamar a la función `createProject` del `TranslationsController`
                $translations = $translationsController->createProjectInstant($nuevo, $request->language_code);
                //$translations = $translationsController->createProject($nuevo, $request->language_code);
                TranslateProjectJob::dispatch($nuevo, $request->language_code)->onQueue('translations');
            }

            

            Log::info($resultado);
            return $resultado;

        }
        else{

            $resultado = [
                'state' => 'COINCIDENCE',
            ];
            
            return $resultado;

        }

        Log::info($resultado);
        return $nuevo;
    }

    public function updateProject(Request $request){

        //    protected $fillable=["name_project","image","name_project","keyCode","user_creator_id","end_date","state","description"];
        Log::info($request->all());
        $path=null;

        //compruebo si ya hay un proyecto con ese nombre
        $project=Project::where('id',$request->id)->first();




        if($project!=null){

            $userId = Auth::id();
            if ($project->user_creator_id != $userId) {
                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($project->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'state' => 'DATE_ENDED',
                        
                    ];
                }
            }

            

            $subDelCreador=User::where('id',$project->user_creator_id)->first()->sub_id;

            if($subDelCreador==null || ($subDelCreador!=3 && $subDelCreador!=6)){
                if($project->from_project_credits!=1){
                    $resultado = [
                        'state' => 'SUB_NOT_ALLOWED',  
                    ];
                    return $resultado;
                }
            }

            if ($request->get('avatar')) {
                
                Log::info('ENTRO EN AVATAR FUNCTION');


                $img = $request->get('avatar');
                $img = str_replace('data:image/jpeg;base64,', '', $img);
                $img = str_replace(' ', '+', $img);
                $img = base64_decode($img);
                $imageName = date('mdYHis') . uniqid() . '.jpeg';
                Storage::disk('public')->put('projects/' . $imageName, $img);
                $path = "projects/" . $imageName;

                Log::info($path);
                //$user->avatar=$path;
                //$request->merge(['avatar' => $path]);

                // compress and optimize uploaded image
                // the compressed image overwrites automatically the original image path

                $fullAvatarPath = Storage::url($path);

                if(file_exists($fullAvatarPath)) {
                    $this->compressImage($fullAvatarPath, $fullAvatarPath, config('app.compressed_images_quality'));
                }
            }

           
            
            $project->name_project=$request->name;
            $project->description=$request->description;
            $project->image=$path;
            $project->keyCode=$request->keyCode;
            $project->end_date=$request->dateEnd;
            //$project->state = Carbon::parse($request->dateEnd)->gt(Carbon::now()) ? 1 : 2;

            
            $project->state = Carbon::now()->startOfDay()->greaterThanOrEqualTo(Carbon::parse($request->dateEnd)->startOfDay()) ? 2 : 1;

            if (!$project->ending_notificable) {

                Log::info('ENTRO EN ending_notificable');
                Log::info('Request dateEnd: ' . $request->dateEnd);
                Log::info('Current date: ' . Carbon::now());
                $isNotEnded = Carbon::parse($request->dateEnd)->gt(Carbon::now());
                Log::info('Is project NOT ended (active): ' . ($isNotEnded ? 'true' : 'false'));
                $project->ending_notificable = $isNotEnded;
                Log::info('------------------------------');
            }


            if (!$project->near_ending_notificable) {
                Log::info('ENTRO EN near_ending_notificable');
                $end = Carbon::parse($request->dateEnd)->endOfDay();
                Log::info('End date (end of day): ' . $end);
                Log::info('Current date: ' . Carbon::now());
                Log::info('End is future: ' . ($end->isFuture() ? 'true' : 'false'));
                Log::info('Days difference: ' . Carbon::now()->diffInDays($end));
                $isMoreThan7Days = $end->isFuture() && Carbon::now()->diffInDays($end) > 7;
                Log::info('Is more than 7 days: ' . ($isMoreThan7Days ? 'true' : 'false'));
                $project->near_ending_notificable = $isMoreThan7Days;
                Log::info('------------------------------');
            }


        
            $project->save();


            $translationsController = new TranslationsController();
            if($request->language_code!='en'){
                // Llamar a la función `createProject` del `TranslationsController`
                $translations = $translationsController->updateProjectInstant($project, $request->language_code);   
            }
            TranslateUpdateProjectJob::dispatch($project, $request->language_code)->onQueue('translations');
            //$translations = $translationsController->updateProyect($project,$request->language_code);
            $resultado = [
                'state' => 'UPDATED',
                'actuProject'=>$project,
            ];
            //Log::info($resultado);
            return $resultado;
        }
        else{

            $resultado = [
                'state' => 'NOT_FOUND',
            ];
            
            return $resultado;

        }

        Log::info($resultado);
        return $nuevo;
    }


    public function deleteProject(Request $request){
        //compruebo si ya hay un proyecto con ese nombre
        $project=Project::where('id',$request->id)->first();

        if($project!=null){

            $subDelCreador=User::where('id',$project->user_creator_id)->first()->sub_id;

            if($subDelCreador==null || ($subDelCreador!=3 && $subDelCreador!=6)){
                $resultado = [
                    'state' => 'SUB_NOT_ALLOWED',  
                ];
                return $resultado;
            }



            if($project->user_creator_id!=Auth::id()){
                $resultado = [
                    'state' => 'NOT_ALLOWED',  
                ];
                return $resultado;
            }
            else{


                //antes de borrar proyecto borro notificaciones de chat, comentarios, etc...


                // Obtener IDs de los chats PN relacionados con el projecto
                $pnChatIds = DB::table('pn_chats')->where('project_id', $request->id)->pluck('id')->toArray();

                // Eliminar notificaciones de esos chats
                DB::table('pn_mensajes_nuevos')->whereIn('pn_chat_id', $pnChatIds)->delete();

                // Eliminar mensajes de esos chats
                DB::table('mensajes_pn_chat')->whereIn('pn_chat_id', $pnChatIds)->delete();

                // ❗ Eliminar TODAS las relaciones de usuarios en esos chats (no solo del usuario actual)
                DB::table('usuarios_pn_chats')->whereIn('pn_chat_id', $pnChatIds)->delete();

                // Eliminar los chats PN
                DB::table('pn_chats')->whereIn('id', $pnChatIds)->delete();

                //------------------------------------------------------------------------


                // Obtener IDs de los chats PN relacionados con el projecto
                $pgChatIds = DB::table('pg_chats')->where('project_id', $request->id)->pluck('id')->toArray();

                // Eliminar notificaciones de esos chats
                DB::table('pg_mensajes_nuevos')->whereIn('pg_chat_id', $pgChatIds)->delete();

                // Eliminar mensajes de esos chats
                DB::table('mensajes_pg_chat')->whereIn('pg_chat_id', $pgChatIds)->delete();

                // ❗ Eliminar TODAS las relaciones de usuarios en esos chats (no solo del usuario actual)
                DB::table('usuarios_pg_chats')->whereIn('pg_chat_id', $pgChatIds)->delete();

                // Eliminar los chats PN
                DB::table('pg_chats')->whereIn('id', $pgChatIds)->delete();


                $project->delete();
                $resultado = [
                    'state' => 'DELETED', 
                ];
                return $resultado;
            }        
        }
        else{
            $resultado = [
                'state' => 'NOT_FOUND',
            ];           
            return $resultado;
        }

    }



   
        
//

    public function obtainParticipantsOfChat(Request $request)
{
    Log::info('>>>>>>>>>>>>>>');
    Log::info($request->all());

    $authId = Auth::id();

    // Obtener bloqueados
    $combinedBlockedIds = BlockedUser::select('user_blocked_id as id')
        ->where('user_id', $authId)
        ->union(
            BlockedUser::select('user_id as id')
                ->where('user_blocked_id', $authId)
        )
        ->distinct()
        ->pluck('id');

    // Usuarios seguidos
   // $fu = FollowedUser::where('user_id', $authId)->pluck('user_followed_id')->toArray();

    // Query base de participantes
    $participantsQuery = User::query()
        //->whereIn('id', $fu)
        ->where('id', '!=', $authId)
        ->where('role_id', 2)
        ->where('id', '!=', 3)
        ->whereNotNull('sub_id');

    // Filtro de texto
    if ($request->has('filter') && $request->filled('filter')) {
        $filter = $request->input('filter');

        $participantsQuery = $participantsQuery->where(function($query) use ($filter) {
            $query->where('name', 'like', "%$filter%")
                ->orWhere('surname1', 'like', "%$filter%")
                ->orWhere('surname2', 'like', "%$filter%")
                ->orWhere('representativeName', 'like', "%$filter%");
        });
    }

    // Filtro por estado
    if ($request->has('state') && $request->state != 0) {
        $participantsQuery = $participantsQuery->where('state', $request->state);
    }

    // Excluir ciertos IDs
    if (!empty($request->participantsIds)) {
        $participantsQuery = $participantsQuery->whereNotIn('id', $request->participantsIds);
    }

    // Excluir bloqueados
    $participantsQuery = $participantsQuery->whereNotIn('id', $combinedBlockedIds);

    // Agregar condición: deben tener un chat con el usuario autenticado
    $participantsQuery = $participantsQuery->whereExists(function ($query) use ($authId) {
        $query->selectRaw(1)
            ->from('usuarios_chats as uc1')
            ->join('usuarios_chats as uc2', 'uc1.chat_id', '=', 'uc2.chat_id')
            ->whereColumn('uc2.user_id', 'users.id')
            ->where('uc1.user_id', $authId);
    });

    // Obtener IDs y participantes
    $participantsIds = $participantsQuery->orderBy('id', 'asc')->limit(4)->pluck('id');
    $participants = $participantsQuery->orderBy('id', 'asc')->limit(4)->get();

    return [
        'participants' => $participants,
        'participantsIds' => $participantsIds
    ];
}

    public function obtainParticipantsOfFollowAndChat(Request $request)
{
    Log::info('>>>>>>>>>>>>>>');
    Log::info($request->all());

    $authId = Auth::id();

    // Obtener bloqueados
    $combinedBlockedIds = BlockedUser::select('user_blocked_id as id')
        ->where('user_id', $authId)
        ->union(
            BlockedUser::select('user_id as id')
                ->where('user_blocked_id', $authId)
        )
        ->distinct()
        ->pluck('id');

    // Usuarios seguidos
    $fu = FollowedUser::where('user_id', $authId)->pluck('user_followed_id')->toArray();

    // Query base de participantes
    $participantsQuery = User::query()
        ->whereIn('id', $fu)
        ->where('id', '!=', $authId)
        ->where('role_id', 2)
        ->where('id', '!=', 3)
        ->whereNotNull('sub_id');

    // Filtro de texto
    if ($request->has('filter') && $request->filled('filter')) {
        $filter = $request->input('filter');

        $participantsQuery = $participantsQuery->where(function($query) use ($filter) {
            $query->where('name', 'like', "%$filter%")
                ->orWhere('surname1', 'like', "%$filter%")
                ->orWhere('surname2', 'like', "%$filter%")
                ->orWhere('representativeName', 'like', "%$filter%");
        });
    }

    // Filtro por estado
    if ($request->has('state') && $request->state != 0) {
        $participantsQuery = $participantsQuery->where('state', $request->state);
    }

    // Excluir ciertos IDs
    if (!empty($request->participantsIds)) {
        $participantsQuery = $participantsQuery->whereNotIn('id', $request->participantsIds);
    }

    // Excluir bloqueados
    $participantsQuery = $participantsQuery->whereNotIn('id', $combinedBlockedIds);

    // Agregar condición: deben tener un chat con el usuario autenticado
    $participantsQuery = $participantsQuery->whereExists(function ($query) use ($authId) {
        $query->selectRaw(1)
            ->from('usuarios_chats as uc1')
            ->join('usuarios_chats as uc2', 'uc1.chat_id', '=', 'uc2.chat_id')
            ->whereColumn('uc2.user_id', 'users.id')
            ->where('uc1.user_id', $authId);
    });

    // Obtener IDs y participantes
    $participantsIds = $participantsQuery->orderBy('id', 'asc')->limit(4)->pluck('id');
    $participants = $participantsQuery->orderBy('id', 'asc')->limit(4)->get();

    return [
        'participants' => $participants,
        'participantsIds' => $participantsIds
    ];
}


    

    public function obtainParticipants(Request $request){
        Log::info('>>>>>>>>>>>>>>');
        Log::info($request->all());


        //--------------------------------------------------

        $combinedBlockedIds = BlockedUser::select('user_blocked_id as id')
        ->where('user_id', Auth::id())
        ->union(
            BlockedUser::select('user_id as id')
                ->where('user_blocked_id', Auth::id())
        )
        ->distinct()
        ->pluck('id'); 

        //--------------------------------------------------
       
    
        $fu=FollowedUser::where('user_id',Auth::id())->pluck('user_followed_id')->toArray();
    
        $participantsQuery = User::query();
        $participantsQuery = $participantsQuery->whereIn('id',$fu);
        $participantsQuery = $participantsQuery->where('id','!=', Auth::id())->where('role_id', 2)->where('id','!=', 3)->whereNotNull('sub_id');

        if ($request->has('filter') && $request->filled('filter')) {
            $filter = $request->input('filter');
        
            $participantsQuery = $participantsQuery->where(function($query) use ($filter) {
                $query->where('name', 'like', "%$filter%")
                      ->orWhere('surname1', 'like', "%$filter%")
                      ->orWhere('surname2', 'like', "%$filter%")
                      ->orWhere('representativeName', 'like', "%$filter%");
            });
        }
        

        if ($request->has('state') && $request->state != 0) {
            $participantsQuery = $participantsQuery->where('state', $request->state);
        }
    
       
        if (!empty($request->participantsIds)) {
            $participantsQuery = $participantsQuery->whereNotIn('id', $request->participantsIds);
            
        }

        $participantsQuery = $participantsQuery->whereNotIn('id', $combinedBlockedIds);
    
        
        $participantsIds = $participantsQuery->orderBy('id', 'asc')->limit(4)->pluck('id');
        $participants = $participantsQuery->orderBy('id', 'asc')->limit(4)->get();




        

        //------------------------------

        $resultado = [
            'participants' => $participants,
            'participantsIds' => $participantsIds
        ];
        
        return $resultado;
        
        }



        public function addParticipants(Request $request){


           // Log::info('->>>>>>>>>>>>>>>>>>>>>>>>>>> addParticipants');

            /*
// Obtener los IDs de los usuarios actualmente asociados al proyecto
            $currentParticipants = UserProject::where('project_id', $projectId)
                ->pluck('user_id')
                ->toArray();

            // Obtener los IDs de los usuarios seleccionados en el request
            $participantIds = $request->participantsSelectedIds;

            // Identificar usuarios a eliminar (los que están actualmente pero no en el nuevo array)
            $usersToRemove = array_diff($currentParticipants, $participantIds);

            // Eliminar los usuarios que ya no están seleccionados
            if (!empty($usersToRemove)) {
                UserProject::where('project_id', $projectId)
                    ->whereIn('user_id', $usersToRemove)
                    ->delete();
            }
            */

            //Log::info($request->all());
            $projectId = $request->theProject;

            

           

           
            
            $project = Project::find($projectId);

            if (!$project) {
                $resultado = [
                    'state' => 'NOT EXIST',
                ];

                return $resultado;
            }

            // Eliminar todos los usuarios previamente asociados al proyecto
            UserProject::where('project_id', $projectId)->delete();

            // Obtener los IDs de los usuarios seleccionados
            $participantIds = $request->participantsSelectedIds;

           // Log::info('antes');

            // Crear un UserProject para cada ID de usuario
            foreach ($participantIds as $userId) {

                //Log::info('entro');

                
               // Log::info('2');
                UserProject::create([
                    'user_id' => $userId,
                    'project_id' => $projectId,
                    'state' => 1, //PENDIENTE DE VERIFICAR
                    'is_admin' => false, // TODAVIA NO
                ]);

                 //Log::info('he creado');

                // Aquí despachas el trabajo
                SendProjectNotification::dispatch($userId, $projectId);

               // Log::info('3');
                //Aqui les envio notificaciones a cada uno
                

/*

                //creo notificacion
                $nuevaNotificacion=Notification::create([
                    "title" => 'Nuevo proyecto asignado',
                    "user_id"=>$userId,
                    "description" => 'Se te añadió a un proyecto nuevo',
                    "data" => json_encode([
                        [
                        "id" => (string) $projectId,
                        "tipoNotificacion" => 'ProjectNewNotificacion',
                        ]
                    ])
                ]);

               // Log::info('4');

                $usuarioActual=User::where('id',$userId)->first();

                $translationsController = new TranslationsController();
                $translation = $translationsController->createNotification($nuevaNotificacion,'en',$usuarioActual->languaje);
          

          //Log::info('5');

                $msg_payload = array(
                    'mtitle' => $translation['title'],//'Nuevo proyecto asignado',
                    'mdesc' => $translation['description'],//'Se te añadió a un proyecto nuevo',
                    'data' => [
                        'id' => (string) $projectId,
                        'tipoNotificacion' => 'ProjectNewNotificacion',
                    ]
                );
       
                $usuarios = DB::table('app_tokens')
                ->where('id_usuario', '=', $userId)
                ->get();
                
                if(collect($usuarios)->isNotEmpty()){  //if($usuarios)      
                   // Log::info('6');
                    $nc=new NotificationsNuevasController();
                    $nc->sendNewProjectNotification($usuarios[0]->id_usuario,$msg_payload,$userId);           
                } 
                else {
                    //Log::info('7');
                   Log::info('No hay tokens');    
                }

                //Log::info('8');
*/
            }

            $resultado = [
                'state' => 'USERS ASSOCIATED',
            ];

            return $resultado;

        }

        public function addParticipantsOfFollows(Request $request){

            Log::info($request->all());

           
            $projectId = $request->theProject;
            $project = Project::find($projectId);

            if (!$project) {
                $resultado = [
                    'state' => 'NOT EXIST',
                ];

                return $resultado;
            }

            $userId = Auth::id();
            if ($project->user_creator_id != $userId) {
                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($project->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'state' => 'DATE_ENDED',
                        
                    ];
                }
            }


            $subDelCreador=User::where('id',$project->user_creator_id)->first()->sub_id;

            if($subDelCreador==null || ($subDelCreador!=3 && $subDelCreador!=6)){
                if($project->from_project_credits!=1){
                    $resultado = [
                        'state' => 'SUB_NOT_ALLOWED' 
                    ];
                    return $resultado;
                }
            }

            
            // Obtener los IDs de los usuarios seleccionados
            $participantIds = $request->participantsSelectedIds;

            $newUsers=[];

            // Crear un UserProject para cada ID de usuario
            foreach ($participantIds as $userId) {

                $p=UserProject::where('project_id', $projectId)->where('user_id',$userId)->first();

                $usuarioActual=User::where('id',$userId)->first();
                if($p==null){

                

                    UserProject::create([
                        'user_id' => $userId,
                        'project_id' => $projectId,
                        'state' => 1, //PENDIENTE DE VERIFICAR
                        'is_admin' => false, // TODAVIA NO
                    ]);

                   
                
                



                //Aqui les envio notificaciones a cada uno
                


                //creo notificacion
                $nuevaNotificacion=Notification::create([
                    "title" => 'New project assigned',
                    "user_id"=>$userId,
                    "description" => 'You have been added to a new project',
                    "data" => json_encode([
                        [
                        "id" => (string) $projectId,
                        "tipoNotificacion" => 'ProjectNewNotificacion',
                        ]
                    ])
                ]);

               

              /*  $translationsController = new TranslationsController();
                $translation = $translationsController->createNotification($nuevaNotificacion,'en',$usuarioActual->languaje);
          */


                $msg_payload = array(
                    'mtitle' => /*$translation['title'],*/'Nuevo proyecto asignado',
                    'mdesc' =>/* $translation['description'],*/'Se te añadió a un proyecto nuevo',
                    'data' => [
                        'id' => (string) $projectId,
                        'tipoNotificacion' => 'ProjectNewNotificacion',
                    ]
                );
       
                $usuarios = DB::table('app_tokens')
                ->where('id_usuario', '=', $userId)
                ->get();
                
                if(collect($usuarios)->isNotEmpty()){  //if($usuarios)      
                    $nc=new NotificationsNuevasController();
                    $nc->sendNewProjectNotification($usuarios[0]->id_usuario,$msg_payload,$userId);           
                } 
                else {
                   Log::info('No hay tokens');    
                }

                }
                //lo añado al array
                array_push($newUsers, $usuarioActual);
            }

            $resultado = [
                'state' => 'USERS ASSOCIATED',
                'newUsers' => $newUsers,
            ];

            return $resultado;

        }




        public function updateParticipants(Request $request)
        {
            Log::info($request->all());

            $projectId = $request->theProject;
            $project = Project::find($projectId);

            if (!$project) {
                return [
                    'state' => 'NOT EXIST',
                ];
            }


           //cambio
            $userId = Auth::id();
            if ($project->user_creator_id != $userId) {
                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($project->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'state' => 'DATE_ENDED',
                        
                    ];
                }
            }


            
            $subDelCreador=User::where('id',$project->user_creator_id)->first()->sub_id;

            if($subDelCreador==null || ($subDelCreador!=3 && $subDelCreador!=6)){
                if($project->from_project_credits!=1){
                    $resultado = [
                        'state' => 'SUB_NOT_ALLOWED' 
                    ];
                    return $resultado;
                }
            }




            // Obtener los IDs de los usuarios actualmente asociados al proyecto
            $currentParticipants = UserProject::where('project_id', $projectId)
                ->pluck('user_id')
                ->toArray();

            // Obtener los IDs de los usuarios seleccionados en el request
            $participantIds = $request->participantsSelectedIds;

            // Identificar usuarios a eliminar (los que están actualmente pero no en el nuevo array)
            $usersToRemove = array_diff($currentParticipants, $participantIds);

            // Eliminar los usuarios que ya no están seleccionados
            if (!empty($usersToRemove)) {
                UserProject::where('project_id', $projectId)
                    ->whereIn('user_id', $usersToRemove)
                    ->delete();
            }

            // Identificar nuevos usuarios a añadir (los que están en el nuevo array pero no en los actuales)
            $usersToAdd = array_diff($participantIds, $currentParticipants);

            // Añadir nuevos usuarios al proyecto
            foreach ($usersToAdd as $userId) {
                UserProject::create([
                    'user_id' => $userId,
                    'project_id' => $projectId,
                    'state' => 1, // PENDIENTE DE VERIFICAR
                    'is_admin' => false, // TODAVIA NO
                ]);

                // Enviar notificación a los nuevos usuarios
                $msg_payload = [
                    'mtitle' => 'Nuevo proyecto asignado',
                    'mdesc' => 'Se te añadió a un proyecto nuevo',
                    'data' => [
                        'id' => (string) $projectId,
                        'tipoNotificacion' => 'ProjectNewNotificacion',
                    ],
                ];

                $usuarios = DB::table('app_tokens')
                    ->where('id_usuario', '=', $userId)
                    ->get();

                if (collect($usuarios)->isNotEmpty()) {
                    $nc = new NotificationsNuevasController();
                    $nc->sendNewProjectNotification($usuarios[0]->id_usuario, $msg_payload, $userId);
                } else {
                    Log::info('No hay tokens');
                }
            }

            return [
                'state' => 'USERS ASSOCIATED',
            ];
        }











    public function obtainProjectParticipants(Request $request){

        Log::info('obtainProjectParticipants');
        Log::info('>>>>>>>>>>>>>>');
        Log::info($request->all());

        $project=Project::where('id',$request->projectId)->first();
        $subDelCreador=User::where('id',$project->user_creator_id)->first()->sub_id;

        if($subDelCreador==null || ($subDelCreador!=3 && $subDelCreador!=6)){
            if($project->from_project_credits!=1){
                $resultado = [
                    'state' => 'SUB_NOT_ALLOWED',
                    'users' => null,  
                ];
                return $resultado;
            }
        }


            $userId = Auth::id();
            if ($project->user_creator_id != $userId) {
                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($project->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'state' => 'DATE_ENDED',
                        
                    ];
                }
            }






       
        //projectId
        $usuariosIds=UserProject::where('project_id',$request->projectId)->pluck('user_id')->toArray();

        $usuarios=User::whereIn('id',$usuariosIds)->get();
       /* $filteredUsers = $usuarios->filter(function ($user) {
            // Usar la política 'view' para verificar si el usuario autenticado puede ver a cada usuario en la colección
            return auth()->user()->can('view', $user);
        })->values();*/
    
        //return $usuarios;//$filteredUsers;

        $resultado = [
            'state' => 'ALLOWED',
            'users' => $usuarios,  
        ];
        return $resultado;
        
        

    }



    public function obtainProjectParticipantToChats(Request $request){

        $chatproject=PGChats::where('id',$request->chatId)->first();
        $usuariosChatIds = UsuariosPGChat::where('pg_chat_id', $request->chatId)->pluck('user_id')->toArray();

        //Obtengo IDs de los usuarios asociados al proyecto
        $usuariosIds = UserProject::where('project_id', $chatproject->project_id)->where('state',2)->pluck('user_id')->toArray();
        //Obtengo ID del creador del proyecto
        $userCreator = Project::where('id', $chatproject->project_id)->first()->user_creator_id;
        $subDelCreador=User::where('id',$userCreator)->first()->sub_id;
        //Elimino duplicados en caso de que el creador ya esté en la lista
        $usuariosIds = array_unique($usuariosIds);
        //Obtengo los usuarios asociados al proyecto excluyendo el usuario autenticado y cualquier usuario bloqueado o que le haya bloqueado
        $usuarios = User::whereIn('id', $usuariosIds);


        if($userCreator!=Auth::id()){
           // Añado el ID del creador del proyecto a la lista de IDs de usuarios
            array_push($usuariosIds, $userCreator);
        }
        // Elimino duplicados en caso de que el creador ya esté en la lista
        $usuariosIds = array_unique($usuariosIds);



        if ($request->opc == 1) {
            // Obtengo los usuarios del proyecto que NO estén en el chat y que no sea el propio usuario
            $usuarios = $usuarios->whereNotIn('id', $usuariosChatIds)->where('id','!=',Auth::id());
        }
        else if($request->opc == 2){
            // Obtengo los usuarios del proyecto que SÍ estén en el chat
            $usuarios = $usuarios->whereIn('id', $usuariosChatIds)->where('id','!=',Auth::id());

        }
        // Obtengo la colección final de usuarios
        $usuarios = $usuarios->get();   
 
        $filteredUsers = $usuarios->filter(function ($user) {
            // Usar la política 'view' para verificar si el usuario autenticado puede ver a cada usuario en la colección
            return auth()->user()->can('view', $user);
         })->values();
 
        $me=User::where('id',Auth::id())->first();
 
        
        //compruebo si se tiene permitido modificar chats
        $state='NOTALLOWED';
        if($subDelCreador!=null && ($subDelCreador==3 || $subDelCreador==6)){
            $state='ALLOWED';
        }
         
 
        $resultado = [
            'participants' => $filteredUsers,
            'me'=> $me,
            'state' =>$state,
        ];
        return $resultado;
         
         
 
    }

    

    public function updateFolderParticipantPermission(Request $request){
        Log::info("Folder ID: " . $request->folderId);
        Log::info("User ID: " . $request->userId);
        Log::info("Permission: " . $request->permission);

        $folder = Folder::where('id', $request->folderId)->first();

        if (!$folder) {
            return response()->json(['message' => 'Folder not found'], 404);
        }

        $userProject = UserProject::where('project_id', $folder->project_id)
            ->where('state', 2)
            ->where('user_id', $request->userId)
            ->first();

        if (!$userProject) {
            return response()->json(['message' => 'User project not found'], 404);
        }

        // Otorgar permisos automáticamente a carpetas padre para permitir navegación
        $this->grantParentFolderPermissions($request->folderId, $userProject->id);

        // Actualizar el permiso de la carpeta solicitada
        $folderPermission = FolderPermission::where('folder_id', $request->folderId)
            ->where('user_project_id', $userProject->id)
            ->first();

        if ($folderPermission) {
            $folderPermission->permission = $request->permission;
            $folderPermission->save();
        } else {
            FolderPermission::create([
                'folder_id' => $request->folderId,
                'user_project_id' => $userProject->id,
                'permission' => $request->permission,
            ]);
        }

        return response()->json(['message' => 'Permiso actualizado correctamente'], 200);
    }

    /**
     * Otorga permisos automáticamente a las carpetas padre para permitir navegación
     * Esto garantiza que el usuario pueda acceder a subcarpetas a través de la jerarquía
     * Compatible con MySQL 5.7+
     */
    private function grantParentFolderPermissions($folderId, $userProjectId) {
        // Obtener todas las carpetas padre iterativamente (compatible con MySQL 5.7)
        $parentFolders = [];
        $currentFolder = Folder::find($folderId);
        $level = 0;
        
        // Navegar hacia arriba en la jerarquía
        while ($currentFolder && $currentFolder->folder_id !== null && $level < 10) {
            $parentFolder = Folder::find($currentFolder->folder_id);
            if ($parentFolder) {
                $parentFolders[] = [
                    'id' => $parentFolder->id,
                    'parent_id' => $parentFolder->folder_id,
                    'project_id' => $parentFolder->project_id,
                    'level' => $level + 1
                ];
                $currentFolder = $parentFolder;
                $level++;
            } else {
                break;
            }
        }

        if (empty($parentFolders)) {
            Log::info("No se encontraron carpetas padre para folder ID {$folderId}");
            return;
        }

        $parentIds = collect($parentFolders)->pluck('id');
        Log::info("Carpetas padre encontradas para folder ID {$folderId}: " . $parentIds->implode(', '));

        // Obtener permisos existentes para optimizar consultas
        $existingPermissions = FolderPermission::where('user_project_id', $userProjectId)
            ->whereIn('folder_id', $parentIds)
            ->pluck('permission', 'folder_id');

        // Otorgar permisos mínimos (navegación) a cada carpeta padre que no tenga permisos
        $newPermissions = [];
        foreach ($parentFolders as $parentFolder) {
            if (!isset($existingPermissions[$parentFolder['id']])) {
                $newPermissions[] = [
                    'folder_id' => $parentFolder['id'],
                    'user_project_id' => $userProjectId,
                    'permission' => 1, // Solo lectura/navegación
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                
                Log::info("Permiso de navegación será otorgado a carpeta padre ID: {$parentFolder['id']}");
            } else {
                Log::info("Carpeta padre ID {$parentFolder['id']} ya tiene permisos: {$existingPermissions[$parentFolder['id']]}");
            }
        }

        // Insertar permisos en lote para mejor rendimiento
        if (!empty($newPermissions)) {
            FolderPermission::insert($newPermissions);
            Log::info("Se otorgaron permisos de navegación a " . count($newPermissions) . " carpetas padre");
        }
    }

    /**
     * Actualiza permisos para múltiples carpetas de un usuario
     * Permite gestión masiva de permisos
     */
    public function updateMultipleFolderPermissions(Request $request){
        Log::info("Actualizando permisos múltiples:");
        Log::info($request->all());

        $userId = $request->userId;
        $permissions = $request->permissions; // Array: [{'folderId': 1, 'permission': 2}, ...]
        
        if (!$permissions || !is_array($permissions)) {
            return response()->json(['message' => 'Permisos no válidos'], 400);
        }

        $updatedCount = 0;
        $errors = [];

        foreach ($permissions as $permissionData) {
            if (!isset($permissionData['folderId']) || !isset($permissionData['permission'])) {
                $errors[] = "Datos de permiso incompletos: " . json_encode($permissionData);
                continue;
            }

            $folderId = $permissionData['folderId'];
            $permission = $permissionData['permission'];

            try {
                // Validar que la carpeta existe
                $folder = Folder::where('id', $folderId)->first();
                if (!$folder) {
                    $errors[] = "Carpeta no encontrada: {$folderId}";
                    continue;
                }

                // Validar que el usuario tiene relación con el proyecto
                $userProject = UserProject::where('project_id', $folder->project_id)
                    ->where('state', 2)
                    ->where('user_id', $userId)
                    ->first();

                if (!$userProject) {
                    $errors[] = "Usuario no tiene acceso al proyecto de la carpeta: {$folderId}";
                    continue;
                }

                // Verificar permisos del usuario actual para gestionar esta carpeta
                $currentUser = Auth::id();
                $project = Project::where('id', $folder->project_id)->first();
                $isCreator = ($project->user_creator_id == $currentUser);
                
                $currentUserProject = UserProject::where('project_id', $folder->project_id)
                    ->where('state', 2)
                    ->where('user_id', $currentUser)
                    ->first();
                    
                $isAdmin = ($currentUserProject && $currentUserProject->is_admin == 1);

                if (!$isCreator && !$isAdmin) {
                    $errors[] = "Sin permisos para gestionar la carpeta: {$folderId}";
                    continue;
                }

                // Otorgar permisos automáticamente a carpetas padre para permitir navegación
                $this->grantParentFolderPermissions($folderId, $userProject->id);

                // Actualizar o crear el permiso
                $folderPermission = FolderPermission::where('folder_id', $folderId)
                    ->where('user_project_id', $userProject->id)
                    ->first();

                if ($folderPermission) {
                    $folderPermission->permission = $permission;
                    $folderPermission->save();
                } else {
                    FolderPermission::create([
                        'folder_id' => $folderId,
                        'user_project_id' => $userProject->id,
                        'permission' => $permission,
                    ]);
                }

                $updatedCount++;

            } catch (\Exception $e) {
                $errors[] = "Error al actualizar carpeta {$folderId}: " . $e->getMessage();
                Log::error("Error actualizando permiso carpeta {$folderId}: " . $e->getMessage());
            }
        }

        $response = [
            'message' => "Permisos actualizados: {$updatedCount}",
            'updated_count' => $updatedCount,
            'total_processed' => count($permissions)
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
            $response['error_count'] = count($errors);
        }

        $statusCode = empty($errors) ? 200 : 207; // 207 = Multi-Status
        
        return response()->json($response, $statusCode);
    }

    /**
     * Obtiene la estructura jerárquica de carpetas para gestión de permisos
     * Formato optimizado para interfaces de usuario
     */
    public function obtainFolderHierarchyForPermissions(Request $request){
        $project = Project::where('id', $request->projectId)->first();
        $userId = Auth::id();
        
        if (!$project) {
            return ['state' => 'PROJECT_NOT_FOUND'];
        }
        
        // Validaciones de permisos y fechas
        if ($project->user_creator_id != $userId) {
            $now = Carbon::now()->startOfDay();
            $endDate = Carbon::parse($project->end_date)->startOfDay();
            if ($now->greaterThanOrEqualTo($endDate)) {
                return ['state' => 'DATE_ENDED'];
            }
        }
        
        $userProject = UserProject::where('project_id', $request->projectId)
            ->where('state', 2)
            ->where('user_id', $userId)
            ->first();
        
        $isCreator = ($project->user_creator_id == $userId);
        $isAdmin = ($userProject && $userProject->is_admin == 1);
        
        if (!$isCreator && !$isAdmin) {
            return ['state' => 'WITHOUT_PERMISSION'];
        }

        // Función recursiva para construir jerarquía
        $buildHierarchy = function($parentId = null) use (&$buildHierarchy, $request) {
            $folders = Folder::where('project_id', $request->projectId)
                ->where('folder_id', $parentId)
                ->orderBy('name')
                ->get();
            
            $result = [];
            foreach ($folders as $folder) {
                $folderData = [
                    'id' => $folder->id,
                    'name' => $folder->name,
                    'parent_id' => $folder->folder_id,
                    'level' => $parentId === null ? 0 : null, // Se calculará después
                    'children' => $buildHierarchy($folder->id),
                    'has_children' => false
                ];
                
                $folderData['has_children'] = !empty($folderData['children']);
                $result[] = $folderData;
            }
            
            return $result;
        };

        // Calcular niveles recursivamente
        $calculateLevels = function($folders, $level = 0) use (&$calculateLevels) {
            foreach ($folders as &$folder) {
                $folder['level'] = $level;
                if (!empty($folder['children'])) {
                    $folder['children'] = $calculateLevels($folder['children'], $level + 1);
                }
            }
            return $folders;
        };

        $hierarchy = $buildHierarchy();
        $hierarchy = $calculateLevels($hierarchy);

        // Obtener usuario específico si se solicita
        $targetUser = null;
        $userPermissions = [];
        
        if ($request->has('targetUserId')) {
            $targetUser = User::find($request->targetUserId);
            if ($targetUser) {
                $targetUserProject = UserProject::where('user_id', $request->targetUserId)
                    ->where('project_id', $request->projectId)
                    ->where('state', 2)
                    ->first();
                
                if ($targetUserProject) {
                    // Obtener todos los IDs de carpetas
                    $getAllFolderIds = function($folders) use (&$getAllFolderIds) {
                        $ids = [];
                        foreach ($folders as $folder) {
                            $ids[] = $folder['id'];
                            if (!empty($folder['children'])) {
                                $ids = array_merge($ids, $getAllFolderIds($folder['children']));
                            }
                        }
                        return $ids;
                    };

                    $allFolderIds = $getAllFolderIds($hierarchy);
                    
                    // Obtener permisos para todas las carpetas
                    foreach ($allFolderIds as $folderId) {
                        $userPermissions[$folderId] = $targetUserProject->getPermissionForFolder($folderId);
                    }
                }
            }
        }

        return [
            'state' => 'SUCCESS',
            'project' => [
                'id' => $project->id,
                'name' => $project->name_project
            ],
            'hierarchy' => $hierarchy,
            'target_user' => $targetUser ? [
                'id' => $targetUser->id,
                'name' => $targetUser->name,
                'email' => $targetUser->email,
                'permissions' => $userPermissions
            ] : null,
            'permission_levels' => [
                1 => 'Solo lectura',
                2 => 'Leer y escribir',
                3 => 'Control total'
            ]
        ];
    }


    public function obtainFoldersPermissions(Request $request){
        Log::info($request->folderId);
        $folder=Folder::where('id',$request->folderId)->first();
        Log::info($folder);
        $project=Project::where('id',$folder->project_id)->first();
        $userId = Auth::id();
        if ($project->user_creator_id != $userId) {
            $now = Carbon::now()->startOfDay();
            $endDate = Carbon::parse($project->end_date)->startOfDay();
            if ($now->greaterThanOrEqualTo($endDate)) {
                return [
                    'state' => 'DATE_ENDED',     
                ];
            }
        }
        
        
        // Obtener IDs de los usuarios asociados al proyecto
        $usuariosIds = UserProject::where('project_id',$folder->project_id)->where('state', 2)->pluck('user_id')->toArray();
    
        // Obtener ID del creador del proyecto
        $tpro=Project::where('id', $folder->project_id)->first();
        $userCreator = $tpro->user_creator_id;
        $subDelCreador = User::where('id', $userCreator)->first()->sub_id;
    
        // Obtener los que no están
        $pendingParticipants = [];
    
        if ($userCreator != Auth::id()) {
            // Añadir el ID del creador del proyecto a la lista de IDs de usuarios
            array_push($usuariosIds, $userCreator);
        }
    
        // Eliminar duplicados en caso de que el creador ya esté en la lista
        $usuariosIds = array_unique($usuariosIds);
    
        // Iniciar la consulta base de usuarios
        $usuariosQuery = User::whereIn('id', $usuariosIds)
            ->where('id', '!=', Auth::id()); // Excluir al usuario autenticado
    
        // Obtener los usuarios filtrados
        $usuarios = $usuariosQuery->get();
    
        $filteredUsers = $usuarios->filter(function ($user) {
            return auth()->user()->can('view', $user);
        })->map(function ($user) use ($folder) {
            // Obtener el UserProject para ese usuario y proyecto
            $userProject = UserProject::where('user_id', $user->id)
                ->where('project_id', $folder->project_id)
                ->first();
        
            // Obtener permiso (default a 1 si no existe relación)
            $permission = $userProject ? $userProject->getPermissionForFolder($folder->id) : 1;
        
            // Agregar campo 'permission' al objeto del usuario
            $user->permission = $permission;
        
            return $user;
        })->values();
        
    
        // Obtener el usuario autenticado
        $me = User::where('id', Auth::id())->first();
        
    
        
    
        // Estado
        $state = 'NOTALLOWED';
        if ($subDelCreador != null && ($subDelCreador == 3 || $subDelCreador == 6)) {
            $state = 'ALLOWED';
        }

        if($tpro->from_project_credits==1){
            $state = 'ALLOWED';
        }
    
        // Resultado
        $resultado = [
            'participants' => $filteredUsers,
            'me' => $me,
            'state' => $state,
        ];
    
        return $resultado;
    }

    /**
     * Obtiene la estructura completa de carpetas del proyecto con permisos
     * Permite gestionar permisos desde cualquier carpeta sin navegar físicamente
     */
    public function obtainProjectFoldersWithPermissions(Request $request){
        Log::info($request->all());
        
        $project = Project::where('id', $request->projectId)->first();
        $userId = Auth::id();
        
        if (!$project) {
            return ['state' => 'PROJECT_NOT_FOUND'];
        }
        
        // Validación de fechas del proyecto
        if ($project->user_creator_id != $userId) {
            $now = Carbon::now()->startOfDay();
            $endDate = Carbon::parse($project->end_date)->startOfDay();
            if ($now->greaterThanOrEqualTo($endDate)) {
                return ['state' => 'DATE_ENDED'];
            }
        }
        
        // Verificar que el usuario tenga permisos para gestionar el proyecto
        $userProject = UserProject::where('project_id', $request->projectId)
            ->where('state', 2)
            ->where('user_id', $userId)
            ->first();
        
        $isCreator = ($project->user_creator_id == $userId);
        $isAdmin = ($userProject && $userProject->is_admin == 1);
        
        if (!$isCreator && !$isAdmin) {
            return ['state' => 'WITHOUT_PERMISSION'];
        }
        
        // Obtener estructura completa de carpetas (compatible con MySQL 5.7)
        $foldersWithStructure = $this->getFoldersHierarchy($request->projectId);
        
        // Obtener participantes del proyecto
        $usuariosIds = UserProject::where('project_id', $request->projectId)
            ->where('state', 2)
            ->pluck('user_id')
            ->toArray();
        
        // Incluir creador del proyecto si no está en la lista
        if (!in_array($project->user_creator_id, $usuariosIds)) {
            $usuariosIds[] = $project->user_creator_id;
        }
        
        // Excluir usuario actual
        $usuariosIds = array_filter($usuariosIds, function($id) use ($userId) {
            return $id != $userId;
        });
        
        $usuarios = User::whereIn('id', $usuariosIds)->get();
        
        // Filtrar usuarios con políticas de privacidad y agregar permisos por carpeta
        $participants = $usuarios->filter(function ($user) {
            return auth()->user()->can('view', $user);
        })->map(function ($user) use ($request, $foldersWithStructure) {
            $userProject = UserProject::where('user_id', $user->id)
                ->where('project_id', $request->projectId)
                ->first();
            
            // Obtener permisos para todas las carpetas
            $folderPermissions = [];
            foreach ($foldersWithStructure as $folder) {
                $permission = $userProject ? $userProject->getPermissionForFolder($folder->id) : 1;
                $folderPermissions[$folder->id] = $permission;
            }
            
            $user->folder_permissions = $folderPermissions;
            $user->is_admin = $userProject ? $userProject->is_admin : 0;
            
            return $user;
        })->values();
        
        // Verificar estado de permisos del proyecto
        $subDelCreador = User::where('id', $project->user_creator_id)->first()->sub_id;
        $state = 'NOTALLOWED';
        if ($subDelCreador != null && ($subDelCreador == 3 || $subDelCreador == 6)) {
            $state = 'ALLOWED';
        }
        if ($project->from_project_credits == 1) {
            $state = 'ALLOWED';
        }
        
        return [
            'state' => 'SUCCESS',
            'project' => [
                'id' => $project->id,
                'name' => $project->name_project,
                'creator_id' => $project->user_creator_id
            ],
            'folders_structure' => $foldersWithStructure,
            'participants' => $participants,
            'permission_state' => $state,
            'current_user' => [
                'id' => $userId,
                'is_creator' => $isCreator,
                'is_admin' => $isAdmin
            ]
        ];
    }

    public function obtainAllProjectParticipants(Request $request){
       
        $project=Project::where('id',$request->projectId)->first();
        $userId = Auth::id();
            if ($project->user_creator_id != $userId) {
                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($project->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'state' => 'DATE_ENDED',
                        
                    ];
                }
            }
        
        
        // Obtener IDs de los usuarios asociados al proyecto
        $usuariosIds = UserProject::where('project_id', $request->projectId)->where('state', 2)->pluck('user_id')->toArray();
    
        // Obtener ID del creador del proyecto
        $tpro=Project::where('id', $request->projectId)->first();
        $userCreator = $tpro->user_creator_id;
        $subDelCreador = User::where('id', $userCreator)->first()->sub_id;
    
        // Obtener los que no están
        $pendingParticipants = [];
    
        if ($userCreator != Auth::id()) {
            // Añadir el ID del creador del proyecto a la lista de IDs de usuarios
            array_push($usuariosIds, $userCreator);
        }
    
        // Eliminar duplicados en caso de que el creador ya esté en la lista
        $usuariosIds = array_unique($usuariosIds);
    
        // Iniciar la consulta base de usuarios
        $usuariosQuery = User::whereIn('id', $usuariosIds)
            ->where('id', '!=', Auth::id()); // Excluir al usuario autenticado
    
        // Verificar si el filtro ha sido proporcionado
        if (!empty($request->filter)) {
            // Filtrar la consulta con el filtro proporcionado
            $usuariosQuery->where(function ($query) use ($request) {
                $query->where('name', 'like', '%' . $request->filter . '%')
                    ->orWhere('representativeName', 'like', '%' . $request->filter . '%')
                    ->orWhere('surname1', 'like', '%' . $request->filter . '%')
                    ->orWhere('surname2', 'like', '%' . $request->filter . '%');
            });
        }
    
        // Obtener los usuarios filtrados
        $usuarios = $usuariosQuery->get();
    
        $filteredUsers = $usuarios->filter(function ($user) {
            // Usar la política 'view' para verificar si el usuario autenticado puede ver a cada usuario en la colección
            return auth()->user()->can('view', $user);
        })->values();
    
        // Obtener el usuario autenticado
        $me = null;
        if (!empty($request->filter)) {
            $me = User::where('id', Auth::id())
                ->where(function ($query) use ($request) {
                    $query->where('name', 'like', '%' . $request->filter . '%')
                        ->orWhere('surname1', 'like', '%' . $request->filter . '%')
                        ->orWhere('surname2', 'like', '%' . $request->filter . '%');
                })
                ->first();
        } else {
            $me = User::where('id', Auth::id())->first();
        }
    
        // Verificar si se deben obtener los participantes pendientes
        if ($request->pendingParticipants == true) {
            $usuariosIds = UserProject::where('project_id', $request->projectId)->where('state', 1)->pluck('user_id')->toArray();
            $pendingParticipantsQuery = User::whereIn('id', $usuariosIds);
    
            // Aplicar el filtro a los participantes pendientes también si el filtro está presente
            if (!empty($request->filter)) {
                $pendingParticipantsQuery->where(function ($query) use ($request) {
                    $query->where('name', 'like', '%' . $request->filter . '%')
                        ->orWhere('representativeName', 'like', '%' . $request->filter . '%')
                        ->orWhere('surname1', 'like', '%' . $request->filter . '%')
                        ->orWhere('surname2', 'like', '%' . $request->filter . '%');
                });
            }
    
            // Obtener los participantes pendientes filtrados
            $pendingParticipants = $pendingParticipantsQuery->get();
            $pendingParticipants = $pendingParticipants->filter(function ($user) {
                return auth()->user()->can('view', $user);
            })->values();
        }
    
        // Estado
        $state = 'NOTALLOWED';
        if ($subDelCreador != null && ($subDelCreador == 3 || $subDelCreador == 6)) {
            $state = 'ALLOWED';
        }

        if($tpro->from_project_credits==1){
            $state = 'ALLOWED';
        }
    
        // Resultado
        $resultado = [
            'participants' => $filteredUsers,
            'me' => $me,
            'pendingParticipants' => $pendingParticipants,
            'state' => $state,
        ];
    
        return $resultado;
    }
    
    


    public function obtainAllProjectParticipantsOLD(Request $request){
        // Obtener IDs de los usuarios asociados al proyecto
        $usuariosIds = UserProject::where('project_id', $request->projectId)->where('state',2)->pluck('user_id')->toArray();

        // Obtener ID del creador del proyecto
        $userCreator = Project::where('id', $request->projectId)->first()->user_creator_id;
        $subDelCreador=User::where('id',$userCreator)->first()->sub_id;

        //obtener los que no estan
        $pendingParticipants=[];

        


        if($userCreator!=Auth::id()){
            // Añadir el ID del creador del proyecto a la lista de IDs de usuarios
            array_push($usuariosIds, $userCreator);
        }
        // Eliminar duplicados en caso de que el creador ya esté en la lista
        $usuariosIds = array_unique($usuariosIds);

         // Iniciar la consulta base de usuarios
        $usuariosQuery = User::whereIn('id', $usuariosIds)
            ->where('id', '!=', Auth::id()); // Excluir al usuario autenticado

        // Verificar si el filtro ha sido proporcionado
        if (!empty($request->filter)) {
            // Filtrar la consulta con el filtro proporcionado
            $usuariosQuery->where(function ($query) use ($request) {
            // Aquí puedes agregar cualquier lógica de filtrado que desees
            // En este caso, se está buscando que el nombre de usuario contenga el filtro
            $query->where('name', 'like', '%' . $request->filter . '%')
            ->orWhere('representativeName', 'like', '%' . $request->filter . '%')
            ->orWhere('surname1', 'like', '%' . $request->filter . '%')
            ->orWhere('surname2', 'like', '%' . $request->filter . '%'); // O también puedes filtrar por otros campos
            });
        }

        // Obtener los usuarios filtrados
        $usuarios = $usuariosQuery->get();

        $filteredUsers = $usuarios->filter(function ($user) {
            // Usar la política 'view' para verificar si el usuario autenticado puede ver a cada usuario en la colección
            return auth()->user()->can('view', $user);
        })->values();


        $me=null;

        if(!empty($request->filter)){
            $me = User::where('id', Auth::id())  // Asegura que la ID sea la de Auth::id()
            ->where(function ($query) use ($request) {
                // Asegura que al menos una de las condiciones de filtro se cumpla
                $query->where('name', 'like', '%' . $request->filter . '%')
                    ->orWhere('surname1', 'like', '%' . $request->filter . '%')
                    ->orWhere('surname2', 'like', '%' . $request->filter . '%');
            })
            ->first();
        }
        else{
            $me=User::where('id',Auth::id())->first();

        }

        

        //return $usuarios;


        if($request->pendingParticipants=true){
            $usuariosIds = UserProject::where('project_id', $request->projectId)->where('state',1)->pluck('user_id')->toArray();
            $pendingParticipants= User::whereIn('id', $usuariosIds);
            $pendingParticipants=$pendingParticipants->filter(function ($user) {
                // Usar la política 'view' para verificar si el usuario autenticado puede ver a cada usuario en la colección
                return auth()->user()->can('view', $user);
            })->values();

        }

        $state='NOTALLOWED';
        if($subDelCreador!=null && ($subDelCreador==3 || $subDelCreador==6)){
            $state='ALLOWED';
        }
        

        $resultado = [
            'participants' => $filteredUsers,
            'me'=> $me,
            'pendingParticipants'=>$pendingParticipants,
            'state' =>$state,
        ];
        return $resultado;
        
        

    }

    public function addPermissionsToParticipants(Request $request){

        Log::info("permisos>>>>>>>>>>>>>>");

        Log::info($request->all());
        $projectId = $request->theProject;
        $project = Project::find($projectId);

        if (!$project) {
            $resultado = [
                'state' => 'NOT EXIST',
            ];
            return $resultado;
        }

       
        UserProject::where('project_id', $projectId)->update(['is_admin' => 0]);
        $adminIds = $request->adminsSelectedIds;

       
        UserProject::where('project_id', $projectId)
                    ->whereIn('user_id', $adminIds)
                    ->update(['is_admin' => 1]);

        $resultado = [
            'state' => 'PERMISSIONS ASSOCIATED',
        ];
        return $resultado;

    }

    public function getFirstsProjectsAndUsersPay(Request $request){
        


        $projects = Project::take(3)->get(); 
        $users = User::where('role_id',2)->where('id','!=',3)->take(7)->get(); 



        $usuarioBuscador=User::where('id',Auth::id())->first();
    
        if($usuarioBuscador->languaje!='en'){
    
            
            $translationsController = new TranslationsController();
            foreach ($users as $usuario) {
    
                $uls=UserLabel::where('user_id', $usuario->id)->take(4)->get();
                foreach ($uls as $ul) {
                    $translation = $translationsController->obtainTranslateUserLabel($ul, $usuarioBuscador->languaje);
                        if (!empty($translation)) {
                            // Asignar la traducción de nombre si existe
                            $ul->value = $translation['value'];
                        }
                    }
                $usuario->translateUserLabels=$uls;
    
    
    
                $actuloc=Location::where('user_id',$usuario->id)->where('actual',1)->first();
                if($actuloc!=null){
                    
                    $translation = $translationsController->obtainTranslateLocation($actuloc, $usuarioBuscador->languaje);
                        if (!empty($translation)) {
                            // Asignar la traducción de nombre si existe
                            $actuloc->value = $translation['value'];
                        }
                    
                }
                $usuario->transActualLoc=$actuloc;
    
                if($usuario->description!=null && $usuario->description!=''){
                    $translationsController = new TranslationsController();
                    $translation = $translationsController->obtainTranslateDescription($usuario,$usuarioBuscador->languaje);
                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        $usuario->description = $translation['description'];
                        $usuario->proffesion=$translation['proffesion'];
        
                    }
                }
    
            }
    
        }




        $resultado = [
            'projects' => $projects,
            'users' => $users,
        ];
        return $resultado;

    }



    public function incrementProjectCount(Request $request){
        $me=User::where('id',Auth::id())->first();
        $me->project_credits=$me->project_credits+1;
        $me->save();
        return $me->project_credits;
    }





    public function obtainProjects(Request $request){
        Log::info($request->all());

       

        if($request->state==1){
            $request = new Request([
                'filtName' => $request->filtName,  
                'state' => 1,                       
                'projectsIds' => $request->projectsIds,          
                'language_code' => $request->language_code
            ]);
            $resultado = $this->obtainAllProjects($request);
            return $resultado;
        }
        else if($request->state==2){
            $request = new Request([
                'filtName' => $request->filtName,  // Nombre del filtro (opcional)
                'state' => 2,                        // Estado del proyecto (opcional)
                'projectsIds' => $request->projectsIds,           // Lista de IDs a excluir (opcional)
                'language_code' => $request->language_code
            ]);
            $resultado = $this->obtainAllProjects($request);
            return $resultado;
        }
        else if($request->state==3){//mis proyectos creados (tanto activos como finalizados)

            $request = new Request([
                'filtName' => $request->filtName,  // Nombre del filtro (opcional)
                'state' => -1,                        // Estado del proyecto (opcional)
                'projectsIds' => $request->projectsIds,           // Lista de IDs a excluir (opcional)
                'language_code' => $request->language_code
            ]);

            // Llamar a la función y pasarle el request
            $resultado = $this->obtainUserCreateProjects($request);
            return $resultado;
        }
        else if($request->state==4){// proyectos con los que colaboro (tanto activos como finalizados)
            $request = new Request([
                'filtName' => $request->filtName,  // Nombre del filtro (opcional)
                'state' => -1,                        // Estado del proyecto (opcional)
                'projectsIds' => $request->projectsIds,           // Lista de IDs a excluir (opcional)
                'language_code' => $request->language_code
            ]);
        
            // Llamar a la función y pasarle el request
            $resultado = $this->obtainProjectsAddedToUser($request);
            return $resultado;
        }

        /*else if($request->state==4 || $request->state==5){
            if($request->state==4){
                $theState=1; 
            }
            if($request->state==5){
                $theState=2;
            }

            $request = new Request([
                'filtName' => $request->filtName,  // Nombre del filtro (opcional)
                'state' => $theState,                        // Estado del proyecto (opcional)
                'projectsIds' => $request->projectsIds,           // Lista de IDs a excluir (opcional)
                'language_code' => $request->language_code
            ]);
        
            // Llamar a la función y pasarle el request
            $resultado = $this->obtainProjectsAddedToUser($request);
            return $resultado;

        }
        else if($request->state==2 || $request->state==3){
            if($request->state==2){
                $theState=1; 
            }
            if($request->state==3){
                $theState=2;
            }

            $request = new Request([
                'filtName' => $request->filtName,  // Nombre del filtro (opcional)
                'state' => $theState,                        // Estado del proyecto (opcional)
                'projectsIds' => $request->projectsIds,           // Lista de IDs a excluir (opcional)
                'language_code' => $request->language_code
            ]);

            // Llamar a la función y pasarle el request
            $resultado = $this->obtainUserCreateProjects($request);
            return $resultado;

        }*/


        


        return null;
    }


        
public function obtainAllProjects(Request $request){
    Log::info('obtainAllProjects>>>>>>>>>>>>>>');
    Log::info($request->all());

    

   

    

    

    // IDS DE PROYECTOS ASOCIADOS A ESTE USUARIO
    $ups = UserProject::where('user_id', Auth::id())
        ->orderBy('project_id', 'asc')
        ->pluck('project_id')
        ->toArray();

    // IDS DE PROYECTOS CREADOS POR ESTE USUARIO
    $ups2 = Project::where('user_creator_id', Auth::id())
        ->orderBy('id', 'asc')
        ->pluck('id')
        ->toArray();

    // UNO AMBOS ARRAYS
    $allProjectIds = array_merge($ups, $ups2);

    // Crear la consulta de proyectos, excluyendo aquellos cuyo creador haya bloqueado al usuario actual o viceversa
    $projectsQuery = Project::whereIn('projects.id', $allProjectIds) // Cambiar `id` por `projects.id`
        ->whereNotIn('user_creator_id', function($query) {
            $query->select('user_id')
                ->from('blocked_users')
                ->where('user_blocked_id', Auth::id());
        })
        ->whereNotIn('user_creator_id', function($query) {
            $query->select('user_blocked_id')
                ->from('blocked_users')
                ->where('user_id', Auth::id());
        });


    $projectsQuery = $projectsQuery->where('state', $request->state);

    if ($request->has('filtName') && $request->filtName != "") {
        $projectsQuery = $projectsQuery->where('name_project', 'like', '%' . $request->filtName . '%');
    }

   // if ($request->has('state') && $request->state != 0) {
       // $projectsQuery = $projectsQuery->where('state', $request->state);
   // }

    if (!empty($request->projectsIds)) {
        $projectsQuery = $projectsQuery->whereNotIn('projects.id', $request->projectsIds); // Cambiar `id` por `projects.id`
    }

    $projectsQuery = $projectsQuery->orderBy('created_at', 'desc');

    // Limitar los resultados y obtener los datos
    $projectsIds = $projectsQuery->limit(4)->pluck('projects.id'); // Cambiar `id` por `projects.id`
    $projects = $projectsQuery->limit(4)->get();

    if($request->language_code!='en'){
        $translationsController = new TranslationsController();
        
        foreach ($projects as $project) {
            
            $translation = $translationsController->obtainTranslateProject($project, $request->language_code);

            if (!empty($translation)) {
                // Asignar la traducción de nombre si existe
                if (isset($translation['name'])) {
                    $project->name_project = $translation['name'];
                }
    
                // Asignar la traducción de la descripción si existe
                if (isset($translation['description'])) {
                    $project->description = $translation['description'];
                }
            }
        }

    }

    $resultado = [
        'projects' => $projects,
        'projectsIds' => $projectsIds
    ];

    return $resultado;
}






    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        Log::info("index");


    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }



    private function compressImage($source, $destination, $quality)
    {
        $info = getimagesize($source);
        $image = null;

        if ($info['mime'] == 'image/jpeg') {
            $image = imagecreatefromjpeg($source);
        }
        elseif ($info['mime'] == 'image/gif') {
            $image = imagecreatefromgif($source);
        }
        elseif ($info['mime'] == 'image/png') {
            $image = imagecreatefrompng($source);
        }

        if(!$image) {
            return null;
        }

        imagejpeg($image, $destination, $quality);

        return $destination;
    }



   /* public function obtainParticipantList(Request $request)
    {
        $userId = Auth::id();
        $projectId = $request->projectId;

        // Verificar que el proyecto exista
        $theProject = Project::find($projectId);
        if (!$theProject) {
            return response()->json(['error' => 'Proyecto no encontrado'], 404);
        }

        // Obtener IDs de usuarios del proyecto (UserProject con estado 2)
        $userProjects = UserProject::where('project_id', $projectId)
            ->where('state', 2)
            ->pluck('user_id')
            ->toArray();

        // Incluir al creador del proyecto si no es el usuario autenticado
        $creatorId = $theProject->user_creator_id;
        if ($creatorId != $userId) {
            $userProjects[] = $creatorId;
        }

        // Eliminar duplicados
        $userProjects = array_unique($userProjects);

        // Obtener IDs de PNChats en los que participa el usuario autenticado
        $pnChatsDelUsuario = UsuariosPNChat::where('user_id', $userId)
            ->pluck('pn_chat_id')
            ->toArray();

        // Obtener IDs de usuarios con los que el autenticado ya tiene PNChat
        $usuariosConChat = UsuariosPNChat::whereIn('pn_chat_id', $pnChatsDelUsuario)
            ->where('user_id', '!=', $userId)
            ->pluck('user_id')
            ->toArray();

        // Filtrar: usuarios del proyecto (y el creador si aplica), que no tengan chat con el autenticado
        $usuariosDisponiblesIds = array_diff($userProjects, $usuariosConChat);

        // Excluir al usuario autenticado del resultado final (por si llegó hasta acá)
        $usuariosDisponiblesIds = array_filter($usuariosDisponiblesIds, fn($id) => $id != $userId);

        // Obtener usuarios finales
        $usuarios = User::whereIn('id', $usuariosDisponiblesIds)->get();

        return response()->json([
            'participants' => $usuarios
        ]);
    }*/


    public function obtainParticipantList(Request $request)
{
    $userId = Auth::id();
    $projectId = $request->projectId;

    \Log::info('--- obtainParticipantList ---');
    \Log::info('Usuario autenticado: ' . $userId);
    \Log::info('Proyecto ID recibido: ' . $projectId);

    // Verificar que el proyecto exista
    $theProject = Project::find($projectId);
    if (!$theProject) {
        \Log::warning("Proyecto no encontrado con ID: $projectId");
        return response()->json(['error' => 'Proyecto no encontrado'], 404);
    }

    // Obtener IDs de usuarios del proyecto (UserProject con estado 2)
    $userProjects = UserProject::where('project_id', $projectId)
        ->where('state', 2)
        ->pluck('user_id')
        ->toArray();

    \Log::info('UserProjects (state 2): ', $userProjects);

    // Incluir al creador del proyecto si no es el usuario autenticado
    $creatorId = $theProject->user_creator_id;
    \Log::info("Creador del proyecto: $creatorId");

    if ($creatorId != $userId) {
        $userProjects[] = $creatorId;
        \Log::info('Se añadió el creador al listado de posibles participantes');
    }

    // Eliminar duplicados
    $userProjects = array_unique($userProjects);
    \Log::info('IDs de usuarios del proyecto + creador (únicos): ', $userProjects);

    // Obtener IDs de PNChats del proyecto actual en los que participa el usuario autenticado
    $pnChatsDelUsuario = PNChats::where('project_id', $projectId)
        ->whereIn('id', function ($query) use ($userId) {
            $query->select('pn_chat_id')
                ->from('usuarios_pn_chats')
                ->where('user_id', $userId);
        })
        ->pluck('id')
        ->toArray();

    \Log::info('PNChats del usuario autenticado en este proyecto: ', $pnChatsDelUsuario);

    // Obtener IDs de usuarios con los que el autenticado ya tiene PNChat
    $usuariosConChat = UsuariosPNChat::whereIn('pn_chat_id', $pnChatsDelUsuario)
        ->where('user_id', '!=', $userId)
        ->pluck('user_id')
        ->toArray();

    \Log::info('Usuarios con los que ya hay chat: ', $usuariosConChat);

    // Filtrar: usuarios que aún no tienen chat con el autenticado
    $usuariosDisponiblesIds = array_diff($userProjects, $usuariosConChat);
    \Log::info('Usuarios disponibles (sin chat): ', $usuariosDisponiblesIds);

    // Excluir al propio autenticado del resultado final
    $usuariosDisponiblesIds = array_filter($usuariosDisponiblesIds, fn($id) => $id != $userId);
    \Log::info('Usuarios disponibles finales (excluyendo al autenticado): ', $usuariosDisponiblesIds);

    // Obtener usuarios finales
    $usuarios = User::whereIn('id', $usuariosDisponiblesIds)->get();
    \Log::info('Usuarios obtenidos: ', $usuarios->toArray());

    return response()->json([
        'participants' => $usuarios
    ]);
}



    public function createNewPnChat(Request $request){

        $thechat=PNChats::create([
            "nombre"=>'chat de usuarios-'.$request->userToCreateId.'-'.Auth::id(),
            "project_id"=>$request->projectId,
        ]);
        $thechat->save();
        Log::info($thechat);

        $uschat=UsuariosPNChat::create([
            "user_id"=>$request->userToCreateId,
            "pn_chat_id"=>$thechat->id,
        ]);
        $uschat->save();

        $uschat=UsuariosPNChat::create([
            "user_id"=>Auth::id(),
            "pn_chat_id"=>$thechat->id,
        ]);
        $uschat->save();

        return response()->json([
            'status' => 'CHAT_CREATED'
        ]);

    }



    public function updateFolder(Request $request){

        //    protected $fillable=["name_project","image","name_project","keyCode","user_creator_id","end_date","state","description"];
        Log::info($request->all());
        $path=null;

        $folder=Folder::where('id',$request->folderId)->first();

        if(!$folder){
            $resultado = [
                'state' => 'NOT_FOUND',
            ];
            return $resultado;
        }



        //compruebo si ya hay un proyecto con ese nombre
        $project=Project::where('id',$folder->project_id)->first();




        if($project!=null){

            $userId = Auth::id();
            if ($project->user_creator_id == $userId) {


                $subDelCreador=User::where('id',$project->user_creator_id)->first()->sub_id;

                if($subDelCreador==null || ($subDelCreador!=3 && $subDelCreador!=6)){
                    if($project->from_project_credits!=1){
                        $resultado = [
                            'state' => 'SUB_NOT_ALLOWED',  
                            'creatorId'=>$project->user_creator_id,
                        ];
                        return $resultado;
                    }
                }

                $folder->name=$request->name;
                $folder->save();
                $resultado = [
                    'state' => 'UPDATED',
                    'actuProject'=>$folder,
                ];
                //Log::info($resultado);
                return $resultado;

                
            }
            else{
                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($project->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'state' => 'DATE_ENDED',
                        
                    ];
                }

            }

            

            $subDelCreador=User::where('id',$project->user_creator_id)->first()->sub_id;

            if($subDelCreador==null || ($subDelCreador!=3 && $subDelCreador!=6)){
                if($project->from_project_credits!=1){
                    $resultado = [
                        'state' => 'SUB_NOT_ALLOWED', 
                        'creatorId'=>$project->user_creator_id, 
                    ];
                    return $resultado;
                }
            }
            $folder->name=$request->name;
            $folder->save();


            
            $resultado = [
                'state' => 'UPDATED',
                'actuProject'=>$folder,
            ];
            //Log::info($resultado);
            return $resultado;
        }
        else{

            $resultado = [
                'state' => 'NOT_FOUND',
            ];
            
            return $resultado;

        }

        Log::info($resultado);
        return $nuevo;
    }



    public function deleteFolder(Request $request){
        Log::info($request->all());
        $path=null;

        $folder=Folder::where('id',$request->folderId)->first();

        if(!$folder){
            $resultado = [
                'state' => 'NOT_FOUND',
            ];
            return $resultado;
        }



        //compruebo si ya hay un proyecto con ese nombre
        $project=Project::where('id',$folder->project_id)->first();




        if($project!=null){

            $userId = Auth::id();
            if ($project->user_creator_id == $userId) {



                $subDelCreador=User::where('id',$project->user_creator_id)->first()->sub_id;

                if($subDelCreador==null || ($subDelCreador!=3 && $subDelCreador!=6)){
                    if($project->from_project_credits!=1){
                        $resultado = [
                            'state' => 'SUB_NOT_ALLOWED',  
                            'creatorId'=>$project->user_creator_id,
                        ];
                        return $resultado;
                    }
                }



                $folder->delete();
                $resultado = [
                    'state' => 'DELETED',
                    'projectId'=>$request->folderId,
                ];
                //Log::info($resultado);
                return $resultado;
            }
            else{

                


                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($project->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'state' => 'DATE_ENDED',
                        
                    ];
                }
            }
            
            
            
            
            //AHORA LOS PERMISOS DEL USUARIO ACTUAL (NO CREADOR) EN DICHA CARPETA
            


                // Obtener el user_project_id correspondiente
                $userProject = UserProject::where('project_id', $project->id)
                ->where('state', 2)
                ->where('user_id', $userId)
                ->first();

                // Si no tiene relación con el proyecto
                if (!$userProject) {
                    return [
                        'state' => 'WITHOUT_PERMISSION',
                    ];
                }

                // Buscar permiso sobre esta carpeta
                $folderPermission = FolderPermission::where('folder_id', $folder->id)
                    ->where('user_project_id', $userProject->id)
                    ->first();

                // Si no hay permiso o es igual a 1 (solo lectura)
                if (!$folderPermission || $folderPermission->permission == 1) {
                    return [
                        'state' => 'WITHOUT_PERMISSION',
                    ];
                }
                
            

            

            $subDelCreador=User::where('id',$project->user_creator_id)->first()->sub_id;

            if($subDelCreador==null || ($subDelCreador!=3 && $subDelCreador!=6)){
                if($project->from_project_credits!=1){
                    $resultado = [
                        'state' => 'SUB_NOT_ALLOWED',  
                        'creatorId'=>$project->user_creator_id,
                    ];
                    return $resultado;
                }
            }

            $folder->delete();
            $resultado = [
                'state' => 'DELETED',
                'projectId'=>$request->folderId,
            ];
            //Log::info($resultado);
            return $resultado;
        }
        else{

            $resultado = [
                'state' => 'NOT_FOUND',
            ];
            
            return $resultado;

        }

        Log::info($resultado);
        return $nuevo;
    }

    /**
     * Obtiene la jerarquía completa de carpetas de un proyecto
     * Compatible con MySQL 5.7+
     */
    private function getFoldersHierarchy($projectId) {
        $allFolders = Folder::where('project_id', $projectId)->get();
        $result = [];
        
        // Función para construir la jerarquía iterativamente
        $buildPath = function($folder, $allFolders) {
            $path = [$folder->name];
            $idPath = [$folder->id];
            $level = 0;
            $currentFolder = $folder;
            
            // Navegar hacia arriba para construir el path completo
            while ($currentFolder->folder_id !== null && $level < 10) {
                $parentFolder = $allFolders->where('id', $currentFolder->folder_id)->first();
                if ($parentFolder) {
                    array_unshift($path, $parentFolder->name);
                    array_unshift($idPath, $parentFolder->id);
                    $currentFolder = $parentFolder;
                    $level++;
                } else {
                    break;
                }
            }
            
            return [
                'level' => count($path) - 1,
                'path' => implode(' > ', $path),
                'id_path' => implode(',', $idPath)
            ];
        };
        
        // Procesar cada carpeta
        foreach ($allFolders as $folder) {
            $pathInfo = $buildPath($folder, $allFolders);
            
            $result[] = (object) [
                'id' => $folder->id,
                'name' => $folder->name,
                'parent_id' => $folder->folder_id,
                'level' => $pathInfo['level'],
                'path' => $pathInfo['path'],
                'id_path' => $pathInfo['id_path']
            ];
        }
        
        // Ordenar por nivel y luego por nombre
        usort($result, function($a, $b) {
            if ($a->level === $b->level) {
                return strcmp($a->name, $b->name);
            }
            return $a->level - $b->level;
        });
        
        return collect($result);
    }


}
