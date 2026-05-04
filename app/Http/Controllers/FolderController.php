<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Folder;
use App\Models\FolderPermission;
use App\Models\Project;
use App\Models\UserProject;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Http\Controllers\Controller;
use \Illuminate\Support\Str;
use App\Models\UserLabel;
use App\Models\TypeCategory;
use App\Models\UserTypeCategory;
use App\Models\FolderArchive;
use App\Models\NotificationPermission;
use Illuminate\Support\Facades\DB;
use App\Models\Notification;
use App\Http\Controllers\TranslationsController; 
use App\Models\TranslateFolderArchive;
use App\Models\TranslateFolder;


use App\Http\Controllers\Api\NotificationsNuevasController;

use Illuminate\Support\Facades\Response;

use Illuminate\Support\Facades\File;
use App\Jobs\TranslateFolderJob;
use App\Jobs\SendFolderNotificationJob;



class FolderController extends Controller
{
    

    public function disableFolderArchives(Request $request){

        
    
        // Obtener el primer archivo ID
       /*$firstArchiveId = $request->archivesIds[0];
    
        // Consulta manual para obtener el proyecto asociado al archivo
        $theProject = DB::table('projects')
            ->join('folders', 'projects.id', '=', 'folders.project_id')
            ->join('folder_archives', 'folders.id', '=', 'folder_archives.folder_id')
            ->where('folder_archives.id', $firstArchiveId)
            ->select('projects.*')
            ->first();*/

        $theProject = Project::where('id',$request->projectId)->first();


        
        if($theProject!=null){

            $userId = Auth::id();
            if ($theProject->user_creator_id != $userId) {
                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($theProject->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'status' => 'DATE_ENDED',
                        
                    ];
                }
            }
        }

        Log::info($request->all());
        Log::info($request->archivesIds);
        FolderArchive::whereIn('id', $request->archivesIds)->update(['available' => 0]);

       
        Folder::whereIn('id', $request->foldersIds)->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Archivos deshabilitados correctamente.'
        ], 200);
    }


    public function obtainProjectFolders(Request $request){

        Log::info('obtainProjectFolders');
        Log::info('>>>>>>>>>>>>>>');
        Log::info($request->all());
       
        //projectId
       // $folders=Folder::where('project_id',$request->projectId)->get();
        //return $folders;
        
        $project=Project::where('id',$request->projectId)->first();
        $userId = Auth::id();
        Log::info($project);



        if($project!=null){

            
            if ($project->user_creator_id != $userId) {
                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($project->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'state' => 'DATE_ENDED',
                        
                    ];
                }
            }
        }


        $folders=[];
        $foldersIds=[];

        $userProject = UserProject::where('project_id', $request->projectId)->where('state', 2)->where('user_id', Auth::id())->first();

        if( ($project->user_creator_id == $userId) || ($userProject!=null && $userProject->is_admin==1) ){
            $folders = Folder::query();
            $folders=$folders->where('project_id', $request->projectId)->whereNull('folder_id');//añade un where folder_id sea null
            $foldersIds=$folders->whereNotIn('id', $request->foldersIds)->orderBy('id', 'desc')->limit(10)->pluck('id');
            $folders=$folders->whereNotIn('id', $request->foldersIds)->orderBy('id', 'desc')->limit(10)->get();

        }
        else{

            // --- Raíces del proyecto con permiso en su subárbol (permiso 2/3) ---
            $accessibleRootIds = $this->getAccessibleRootFolders($request->projectId, $userProject->id);

// Base de consulta: carpetas raíz del proyecto
$baseFolders = Folder::query()
    ->where('project_id', $request->projectId)
    ->whereNull('folder_id');

// Si NO es el creador del proyecto, filtramos por las raíces accesibles

    // Si no hay accesibles, forzamos a que no traiga ninguna
    $baseFolders->whereIn('id', $accessibleRootIds->isEmpty() ? [-1] : $accessibleRootIds);


// Paginación/scroll infinito como tenías
$excludeIds = $request->foldersIds ?? [];

$foldersIds = (clone $baseFolders)
    ->whereNotIn('id', $excludeIds)
    ->orderBy('id', 'desc')
    ->limit(10)
    ->pluck('id');

$folders = (clone $baseFolders)
    ->whereNotIn('id', $excludeIds)
    ->orderBy('id', 'desc')
    ->limit(10)
    ->get();


        }


        


       /* if($request->language_code!='en'){
            $translationsController = new TranslationsController();

            foreach ($folders as $folder) {

                $translation = $translationsController->obtainTranslateFolder($folder, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        if (isset($translation['name'])) {
                            $folder->name = $translation['name'];
                        }
            
                        
                    }
                }
        }*/
        

        $resultado = array(
            'folders' => $folders,
            'foldersIds' => $foldersIds
        );

        return $resultado;

    }






    public function obtainProjectFoldersAndFiles(Request $request){

        Log::info('obtainProjectFolders');
        Log::info('>>>>>>>>>>>>>>');
        Log::info($request->all());
       
        //projectId
       // $folders=Folder::where('project_id',$request->projectId)->get();
        //return $folders;
        
        $project=Project::where('id',$request->projectId)->first();
        $userId = Auth::id();
        Log::info($project);



        if($project!=null){

            
            if ($project->user_creator_id != $userId) {
                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($project->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'state' => 'DATE_ENDED',
                        
                    ];
                }
            }
        }


        $folders=[];
        $foldersIds=[];

        $userProject = UserProject::where('project_id', $request->projectId)->where('state', 2)->where('user_id', Auth::id())->first();

        if( ($project->user_creator_id == $userId) || ($userProject!=null && $userProject->is_admin==1) ){
            $folders = Folder::query();
            $folders=$folders->where('project_id', $request->projectId)->whereNull('folder_id');//añade un where folder_id sea null
            $foldersIds=$folders->whereNotIn('id', $request->foldersIds)->orderBy('id', 'desc')->limit(10)->pluck('id');
            $folders=$folders->whereNotIn('id', $request->foldersIds)->orderBy('id', 'desc')->limit(10)->get();

        }
        else{

            // --- Raíces del proyecto con permiso en su subárbol (permiso 2/3) ---
            $accessibleRootIds = $this->getAccessibleRootFolders($request->projectId, $userProject->id);

// Base de consulta: carpetas raíz del proyecto
$baseFolders = Folder::query()
    ->where('project_id', $request->projectId)
    ->whereNull('folder_id');

// Si NO es el creador del proyecto, filtramos por las raíces accesibles

    // Si no hay accesibles, forzamos a que no traiga ninguna
    $baseFolders->whereIn('id', $accessibleRootIds->isEmpty() ? [-1] : $accessibleRootIds);


// Paginación/scroll infinito como tenías
$excludeIds = $request->foldersIds ?? [];

$foldersIds = (clone $baseFolders)
    ->whereNotIn('id', $excludeIds)
    ->orderBy('id', 'desc')
    ->limit(10)
    ->pluck('id');

$folders = (clone $baseFolders)
    ->whereNotIn('id', $excludeIds)
    ->orderBy('id', 'desc')
    ->limit(10)
    ->get();


        }


         // Marcar tipo
        foreach ($folders as $fItem) {
            $fItem->thetype = 'folder';
        }


       /* if($request->language_code!='en'){
            $translationsController = new TranslationsController();

            foreach ($folders as $folder) {

                $translation = $translationsController->obtainTranslateFolder($folder, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        if (isset($translation['name'])) {
                            $folder->name = $translation['name'];
                        }
            
                        
                    }
                }
        }*/


        $multimedias=[];
        $multimediasIds=[];

        $multimedias = FolderArchive::query();
        $multimedias=$multimedias->where('available',1);
        $multimedias=$multimedias->where('project_id', $request->projectId);
        $multimedias=$multimedias->whereNull('folder_id'); // Solo archivos del nivel raíz (sin carpeta)
        $multimediasIds=$multimedias->whereNotIn('id', $request->multimediasIds)->orderBy('id', 'desc')->limit(10)->pluck('id');
        $multimedias=$multimedias->whereNotIn('id', $request->multimediasIds)->orderBy('id', 'desc')->limit(10)->get();

        

        $resultado = array(
            'folders' => $folders,
            'foldersIds' => $foldersIds,
            'multimedias' => $multimedias,
            'multimediasIds' => $multimediasIds,
        );

        return $resultado;

    }





    public function createNewFirstLevelFolder(Request $request){

        Log::info($request->all());
        $projectId = $request->projectId;
        $project = Project::find($projectId);

        if (!$project) {
            return ['state' => 'PROJECT_NOT_FOUND'];
        }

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

                $nuevo=Folder::create(["name"=>$request->name,
                    "project_id"=>$request->projectId,
                ]);

                // Otorgar permisos automáticamente a todos los participantes del proyecto
                $this->grantFolderAccessToAllParticipants($nuevo);

                $nuevo->thetype='folder';

                $resultado = [
                    'state' => 'CREATED',
                    'actuProject'=>$nuevo,
                ];
                //-------------------------------------------------------------------------------


                Log::info('COMPRUEBO SI LOS USUARIOS ASOCIADOS AL PROYECTO TIENEN TOKENS');
        

                $userIds = DB::table('app_tokens')
                ->join('user_projects', 'app_tokens.id_usuario', '=', 'user_projects.user_id')
                ->where('user_projects.project_id', '=', $request->projectId)
                ->select('app_tokens.id_usuario')
                ->distinct()
                ->pluck('id_usuario');


                $userIds->push($project->user_creator_id);//añado tambien al creador del proyecto

                Log::info($userIds);

                foreach ($userIds as $userId) {

                    $usuarioActual=User::where('id',$userId)->first();

                    //creo notificacion
                    $nuevaNotificacion=Notification::create([
                        "title" => 'Nueva carpeta creada',
                        "user_id"=>$userId,
                        "description" => 'Se añadió una nueva carpeta en el proyecto: '.$project->name_project,
                        "data" => json_encode([
                            [
                            "id" => (string) $nuevo->id,
                            "tipoNotificacion" => 'FolderNewNotificacion',
                            ]
                        ])
                    ]);

                
                    SendFolderNotificationJob::dispatch($nuevaNotificacion, $userId, $nuevo->id)->onQueue('notifications');
                }


























                //------------------------------------------------------------------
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
            $nuevo=Folder::create(["name"=>$request->name,
                "project_id"=>$request->projectId,
            ]);

            $nuevo->thetype='folder';

            $resultado = [
                'state' => 'CREATED',
                'actuProject'=>$nuevo,
            ];
            //Log::info($resultado);
            return $resultado;
        

        
    }



    public function createNewFolder(Request $request){

        Log::info($request->all());

        $folderId = $request->folderId;
        $folder = Folder::find($folderId);

        if (!$folder) {
            return ['state' => 'FOLDER_NOT_FOUND'];
        }
        


        $projectId = $request->projectId;
        $project = Project::find($projectId);

        if (!$project) {
            return ['state' => 'PROJECT_NOT_FOUND'];
        }




        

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

                $nuevo=Folder::create(["name"=>$request->name,
                    "folder_id"=>$request->folderId,
                    "project_id"=>$request->projectId,
                ]);

                // Otorgar permisos automáticamente a todos los participantes del proyecto
                $this->grantFolderAccessToAllParticipants($nuevo);

                $nuevo->thetype='folder';

                $resultado = [
                    'state' => 'CREATED',
                    'actuProject'=>$nuevo,
                ];
                //-------------------------------------------------------------------------------


                Log::info('COMPRUEBO SI LOS USUARIOS ASOCIADOS AL PROYECTO TIENEN TOKENS');
        

                $userIds = DB::table('app_tokens')
                ->join('user_projects', 'app_tokens.id_usuario', '=', 'user_projects.user_id')
                ->where('user_projects.project_id', '=', $request->projectId)
                ->select('app_tokens.id_usuario')
                ->distinct()
                ->pluck('id_usuario');


                $userIds->push($project->user_creator_id);//añado tambien al creador del proyecto

                Log::info($userIds);

                foreach ($userIds as $userId) {

                    $usuarioActual=User::where('id',$userId)->first();

                    //creo notificacion
                    $nuevaNotificacion=Notification::create([
                        "title" => 'Nueva carpeta creada',
                        "user_id"=>$userId,
                        "description" => 'Se añadió una nueva carpeta en el proyecto: '.$project->name_project,
                        "data" => json_encode([
                            [
                            "id" => (string) $nuevo->id,
                            "tipoNotificacion" => 'FolderNewNotificacion',
                            ]
                        ])
                    ]);

                
                    SendFolderNotificationJob::dispatch($nuevaNotificacion, $userId, $nuevo->id)->onQueue('notifications');
                }


























                //------------------------------------------------------------------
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
            $nuevo=Folder::create(["name"=>$request->name,
                "folder_id"=>$request->folderId,
                "project_id"=>$request->projectId,
            ]);

            $nuevo->thetype='folder';

            $resultado = [
                'state' => 'CREATED',
                'actuProject'=>$nuevo,
            ];
            //Log::info($resultado);
            return $resultado;
        

        
    }




    public function createNewProjectLink(Request $request){
        Log::info($request->all());
        $projectId = $request->projectId;
        $project = Project::find($projectId);
        if (!$project) {
            return ['state' => 'PROJECT_NOT_FOUND'];
        }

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

                $nuevo=FolderArchive::create(["link_name"=>$request->name,
                    "folder_id"=>null,
                    "project_id"=>$request->projectId,
                    "link_value"=>$request->url,
                ]);

                

    


                $nuevo->thetype='link';

                $resultado = [
                    'state' => 'CREATED',
                    'actuProject'=>$nuevo,
                ];
                //-------------------------------------------------------------------------------


               /* Log::info('COMPRUEBO SI LOS USUARIOS ASOCIADOS AL PROYECTO TIENEN TOKENS');
        

                $userIds = DB::table('app_tokens')
                ->join('user_projects', 'app_tokens.id_usuario', '=', 'user_projects.user_id')
                ->where('user_projects.project_id', '=', $request->projectId)
                ->select('app_tokens.id_usuario')
                ->distinct()
                ->pluck('id_usuario');


                $userIds->push($project->user_creator_id);//añado tambien al creador del proyecto

                Log::info($userIds);

                foreach ($userIds as $userId) {

                    $usuarioActual=User::where('id',$userId)->first();

                    //creo notificacion
                    $nuevaNotificacion=Notification::create([
                        "title" => 'Nueva carpeta creada',
                        "user_id"=>$userId,
                        "description" => 'Se añadió una nueva carpeta en el proyecto: '.$project->name_project,
                        "data" => json_encode([
                            [
                            "id" => (string) $nuevo->id,
                            "tipoNotificacion" => 'FolderNewNotificacion',
                            ]
                        ])
                    ]);

                
                    SendFolderNotificationJob::dispatch($nuevaNotificacion, $userId, $nuevo->id)->onQueue('notifications');
                }*/


























                //------------------------------------------------------------------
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
            $nuevo=FolderArchive::create(["link_name"=>$request->name,
                    "folder_id"=>null,
                    "project_id"=>$request->projectId,
                    "link_value"=>$request->url,
                ]);

            $nuevo->thetype='link';

            $resultado = [
                'state' => 'CREATED',
                'actuProject'=>$nuevo,
            ];
            //Log::info($resultado);
            return $resultado;
        

        
    }





    public function createNewFolderLink(Request $request){

        Log::info($request->all());

        $folderId = $request->folderId;
        $folder = Folder::find($folderId);

        if (!$folder) {
            return ['state' => 'FOLDER_NOT_FOUND'];
        }
        


        $projectId = $request->projectId;
        $project = Project::find($projectId);

        if (!$project) {
            return ['state' => 'PROJECT_NOT_FOUND'];
        }




        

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

                $nuevo=FolderArchive::create(["link_name"=>$request->name,
                    "folder_id"=>$request->folderId,
                    "project_id"=>$request->projectId,
                    "link_value"=>$request->url,
                ]);

                

    


                $nuevo->thetype='link';

                $resultado = [
                    'state' => 'CREATED',
                    'actuProject'=>$nuevo,
                ];
                //-------------------------------------------------------------------------------


               /* Log::info('COMPRUEBO SI LOS USUARIOS ASOCIADOS AL PROYECTO TIENEN TOKENS');
        

                $userIds = DB::table('app_tokens')
                ->join('user_projects', 'app_tokens.id_usuario', '=', 'user_projects.user_id')
                ->where('user_projects.project_id', '=', $request->projectId)
                ->select('app_tokens.id_usuario')
                ->distinct()
                ->pluck('id_usuario');


                $userIds->push($project->user_creator_id);//añado tambien al creador del proyecto

                Log::info($userIds);

                foreach ($userIds as $userId) {

                    $usuarioActual=User::where('id',$userId)->first();

                    //creo notificacion
                    $nuevaNotificacion=Notification::create([
                        "title" => 'Nueva carpeta creada',
                        "user_id"=>$userId,
                        "description" => 'Se añadió una nueva carpeta en el proyecto: '.$project->name_project,
                        "data" => json_encode([
                            [
                            "id" => (string) $nuevo->id,
                            "tipoNotificacion" => 'FolderNewNotificacion',
                            ]
                        ])
                    ]);

                
                    SendFolderNotificationJob::dispatch($nuevaNotificacion, $userId, $nuevo->id)->onQueue('notifications');
                }*/


























                //------------------------------------------------------------------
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
            $nuevo=FolderArchive::create(["link_name"=>$request->name,
                    "folder_id"=>$request->folderId,
                    "project_id"=>$request->projectId,
                    "link_value"=>$request->url,
                ]);

            $nuevo->thetype='link';

            $resultado = [
                'state' => 'CREATED',
                'actuProject'=>$nuevo,
            ];
            //Log::info($resultado);
            return $resultado;
        

        
    }









    public function createNewFolder0(Request $request){
    
        Log::info('LLEGO A CREATE FOLDER ');
        Log::info($request->all());


        $theProject=Project::where('id',$request->project_id)->first();
        if($theProject!=null){

            $userId = Auth::id();
            if ($theProject->user_creator_id != $userId) {
                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($theProject->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'state' => 'DATE_ENDED',
                        
                    ];
                }
            }
        }


        


        $nuevo=Folder::create(["name"=>$request->name,
            "image"=>$request->get('image'),
            "project_id"=>$request->project_id,

        ]);
    
        $nuevo->save();

        Log::info('FOLDER CREADO: ');
        Log::info($nuevo);

        //traducir 

        /*if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            $translation = $translationsController->createFolderInstant($nuevo, $request->language_code);
            //$translations = $translationsController->createFolder($nuevo, $request->language_code);
            TranslateFolderJob::dispatch($nuevo, $request->language_code)->onQueue('translations');
        }*/


        if($request->multimediaIds){
            $mIds=$request->multimediaIds;
            if (is_array($mIds)) {
                foreach ($mIds as $multimediaId) {
                    Log::info("Multimedia ID: " . $multimediaId);
                    $multiMediaItem=FolderArchive::where('id',$multimediaId)->first();
                    $multiMediaItem->folder_id=$nuevo->id;
                    $multiMediaItem->save();
                }
            } else {
                Log::warning("La variable multimediaIds no es un array válido.");
            }

        }

        Log::info('EMPIEZO NOTIFICACIONES: ');

        

    
        //Aqui les envio notificaciones a cada uno
        


        //COMPRUEBO SI LOS USUARIOS ASOCIADOS AL PROYECTO TIENEN TOKENS

        Log::info('COMPRUEBO SI LOS USUARIOS ASOCIADOS AL PROYECTO TIENEN TOKENS');
        

        $userIds = DB::table('app_tokens')
        ->join('user_projects', 'app_tokens.id_usuario', '=', 'user_projects.user_id')
        ->where('user_projects.project_id', '=', $request->project_id)
        ->select('app_tokens.id_usuario')
        ->distinct()
        ->pluck('id_usuario');


        $userIds->push($theProject->user_creator_id);//añado tambien al creador del proyecto

        Log::info($userIds);

        foreach ($userIds as $userId) {

            $usuarioActual=User::where('id',$userId)->first();

            //creo notificacion
            $nuevaNotificacion=Notification::create([
                "title" => 'New folder created',
                "user_id"=>$userId,
                "description" => 'A new folder has been added to the project: '.$theProject->name_project,
                "data" => json_encode([
                    [
                    "id" => (string) $nuevo->id,
                    "tipoNotificacion" => 'FolderNewNotificacion',
                    ]
                ])
            ]);

           /* $translation = $translationsController->createNotification($nuevaNotificacion,'en',$usuarioActual->languaje);
      

            $msg_payload = array(
                'mtitle' => $translation['title'],//'Nueva carpeta creada',
                'mdesc' => $translation['description'],//'Se añadió una nueva carpeta en el proyecto: '.$theProject->name_project,
                'data' => [
                    'id' => (string) $nuevo->id,
                    'tipoNotificacion' => 'FolderNewNotificacion',
                ]
            );


            $permissions=NotificationPermission::where('user_id',$userId)->first();
            $nc=new NotificationsNuevasController();
            $nc->sendNewFolderNotification($userId,$msg_payload,$permissions);*/
            SendFolderNotificationJob::dispatch($nuevaNotificacion, $userId, $nuevo->id)->onQueue('notifications');
        }

        
        
    

       // return $nuevo;
        return [
            'state' => 'FOLDER_CREATED',
            
        ];

    }






    public function createFolder(Request $request){
    
        Log::info('LLEGO A CREATE FOLDER ');
        Log::info($request->all());


        $theProject=Project::where('id',$request->project_id)->first();
        if($theProject!=null){

            $userId = Auth::id();
            if ($theProject->user_creator_id != $userId) {
                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($theProject->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'state' => 'DATE_ENDED',
                        
                    ];
                }
            }
        }


        if ($request->get('image') && !Str::startsWith($request->get('image'), 'http')) {
            $img = $request->get('image');
            $img = str_replace('data:image/jpeg;base64,', '', $img);
            $img = str_replace(' ', '+', $img);
            $img = base64_decode($img);
            $imageName = date('mdYHis') . uniqid() . '.jpeg';
            Storage::disk('public')->put('users/' . $imageName, $img);
            $path = "users/" . $imageName;
            $request->merge(['image' => $path]);

            // compress and optimize uploaded image
            // the compressed image overwrites automatically the original image path

            //$fullimagePath = public_storage_path($path);//ANTERIOR
            $fullimagePath = Storage::url($path);
            if(file_exists($fullimagePath)) {
                $this->compressImage($fullimagePath, $fullimagePath, config('app.compressed_images_quality'));
            }
        }


        $nuevo=Folder::create(["name"=>$request->name,
            "image"=>$request->get('image'),
            "project_id"=>$request->project_id,

        ]);
    
        $nuevo->save();

        // Otorgar permisos automáticamente a todos los participantes del proyecto
        $this->grantFolderAccessToAllParticipants($nuevo);

        Log::info('FOLDER CREADO: ');
        Log::info($nuevo);

        //traducir 

        /*if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            $translation = $translationsController->createFolderInstant($nuevo, $request->language_code);
            //$translations = $translationsController->createFolder($nuevo, $request->language_code);
            TranslateFolderJob::dispatch($nuevo, $request->language_code)->onQueue('translations');
        }*/


        if($request->multimediaIds){
            $mIds=$request->multimediaIds;
            if (is_array($mIds)) {
                foreach ($mIds as $multimediaId) {
                    Log::info("Multimedia ID: " . $multimediaId);
                    $multiMediaItem=FolderArchive::where('id',$multimediaId)->first();
                    $multiMediaItem->folder_id=$nuevo->id;
                    $multiMediaItem->save();
                }
            } else {
                Log::warning("La variable multimediaIds no es un array válido.");
            }

        }

        Log::info('EMPIEZO NOTIFICACIONES: ');

        

    
        //Aqui les envio notificaciones a cada uno
        


        //COMPRUEBO SI LOS USUARIOS ASOCIADOS AL PROYECTO TIENEN TOKENS

        Log::info('COMPRUEBO SI LOS USUARIOS ASOCIADOS AL PROYECTO TIENEN TOKENS');
        

        $userIds = DB::table('app_tokens')
        ->join('user_projects', 'app_tokens.id_usuario', '=', 'user_projects.user_id')
        ->where('user_projects.project_id', '=', $request->project_id)
        ->select('app_tokens.id_usuario')
        ->distinct()
        ->pluck('id_usuario');


        $userIds->push($theProject->user_creator_id);//añado tambien al creador del proyecto

        Log::info($userIds);

        foreach ($userIds as $userId) {

            $usuarioActual=User::where('id',$userId)->first();

            //creo notificacion
            $nuevaNotificacion=Notification::create([
                "title" => 'New folder created',
                "user_id"=>$userId,
                "description" => 'A new folder has been added to the project: '.$theProject->name_project,
                "data" => json_encode([
                    [
                    "id" => (string) $nuevo->id,
                    "tipoNotificacion" => 'FolderNewNotificacion',
                    ]
                ])
            ]);

           /* $translation = $translationsController->createNotification($nuevaNotificacion,'en',$usuarioActual->languaje);
      

            $msg_payload = array(
                'mtitle' => $translation['title'],//'Nueva carpeta creada',
                'mdesc' => $translation['description'],//'Se añadió una nueva carpeta en el proyecto: '.$theProject->name_project,
                'data' => [
                    'id' => (string) $nuevo->id,
                    'tipoNotificacion' => 'FolderNewNotificacion',
                ]
            );


            $permissions=NotificationPermission::where('user_id',$userId)->first();
            $nc=new NotificationsNuevasController();
            $nc->sendNewFolderNotification($userId,$msg_payload,$permissions);*/
            SendFolderNotificationJob::dispatch($nuevaNotificacion, $userId, $nuevo->id)->onQueue('notifications');
        }

        
        
    

       // return $nuevo;
        return [
            'state' => 'FOLDER_CREATED',
            
        ];

    }








    







    public function obtainFolderData(Request $request){
    
        Log::info($request->all());
        //$request->language_code
        $userId = Auth::id();
        $folder=Folder::where('id',$request->folderId)->first();
        $userProject=null;
        $folderPermission=null;

        if(!$folder){
            return [
                'state' => 'NOT_FOUND',
            ];
        }
        
        





        $permission=3;
        $theProject=Project::where('id',$folder->project_id)->first();
        $folder->creator=$theProject->user_creator_id == $userId;
        if($theProject!=null){

            
            if ($theProject->user_creator_id != $userId) {
                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($theProject->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'state' => 'DATE_ENDED',
                        
                    ];
                }


                 // Obtener el user_project_id correspondiente
                    $userProject = UserProject::where('project_id', $theProject->id)
                    ->where('state', 2)
                    ->where('user_id', $userId)
                    ->first();

                // Si no tiene relación con el proyecto
                if (!$userProject) {

                    Log::info('WP 1');
                    return [
                        'state' => 'WITHOUT_PERMISSION',
                    ];
                }

                // Buscar permiso sobre esta carpeta
                $folderPermission = FolderPermission::where('folder_id', $folder->id)
                    ->where('user_project_id', $userProject->id)
                    ->first();


                Log::info('folderPermission');
                Log::info($folderPermission);

                // Si no hay permiso, no es admin o es igual a 1 
                //if ($userProject->is_admin==0 && (!$folderPermission || $folderPermission->permission == 1) ) {
                     //Log::info('WP 2');
                    //return [
                    //    'state' => 'WITHOUT_PERMISSION',
                  //  ];
                //}
                //else{

                    if($userProject->is_admin==1){
                        $permission=3;
                    }
                    else{
                        if(!$folderPermission ){
                            $permission=1;

                        }
                        else{
                            $permission=$folderPermission->permission;
                        }
                    }
                //}
            }
        }




        $multimedias=[];
        $multimediasIds=[];

       

        
        if( ($folder->creator) || ($userProject!=null && $userProject->is_admin==1) || ($folderPermission!=null && $folderPermission->permission>1) ){


            $multimedias = FolderArchive::query();
            $multimedias=$multimedias->where('available',1);
            $multimedias=$multimedias->where('folder_id', $request->folderId);

            /*if($request->language_code!='en'){
                $translationsController = new TranslationsController();

                $translation = $translationsController->obtainTranslateFolder($folder, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        if (isset($translation['name'])) {
                            $folder->name = $translation['name'];
                        }
            
                        
                    }
            }*/

            
                

            $multimediasIds=$multimedias->whereNotIn('id', $request->multimediasIds)->orderBy('id', 'desc')->limit(10)->pluck('id');
            $multimedias=$multimedias->whereNotIn('id', $request->multimediasIds)->orderBy('id', 'desc')->limit(10)->get();

            /*if($request->language_code!='en'){
                $translationsController = new TranslationsController();
                
                foreach ($multimedias as $multimedia) {
                // Log::info($multimedia->archive['download_link']);
                $archiveData = json_decode($multimedia->archive, true);
                foreach ($archiveData as $file) {
                        // Verificar si 'download_link' contiene '.pdf'
                        if (strpos($file['download_link'], '.pdf') !== false) {
                            Log::info("traduccion de pdf detectada");
                            $translation = $translationsController->obtainTranslateFolderArchive($multimedia,$file['original_name'], $request->language_code);

                            if (!empty($translation)) {
                                // Asignar la traducción de nombre si existe
                                if (isset($translation['name'])) {
                                    Log::info("traduccion pdf obtenida");
                                    Log::info($translation['name']);
                                    $multimedia->pdf_name_translate = $translation['name'];
                                    Log::info("traduccion de pdf alamacenada");
                                }
                    
                                
                            }
                        }
                        else{
                            Log::info("el archivo multimedia no es un pdf");
                        }
                    }
                }

            }*/

        }

            $subFolders=[];

            Log::info("ANTES DE ENTRAR");
            Log::info($userProject);
            Log::info('---------');
            Log::info($theProject->user_creator_id == $userId);
            Log::info('---------');
            Log::info($theProject->user_creator_id);
            Log::info('---------');
            Log::info($userId);
            Log::info('---------');

            if (($userProject!=null &&  $userProject->is_admin) || ($folder->creator)) {
                 Log::info("LA SUAVE");
                $subFolders= Folder::where('folder_id',$request->folderId)->orderBy('id', 'desc')->get();
            }
            else{

                Log::info("LA POTENTE");


                // --- Solo subcarpetas directas que (ellas o alguna descendiente) tengan permiso 2/3 ---
                $rootChildIds = $this->getAccessibleChildFolders($request->folderId, $userProject->id);

                // Ahora traemos solo esas subcarpetas directas
                $subFolders = Folder::whereIn('id', $rootChildIds)->orderBy('id', 'desc')->get();




            }
        
        


        

        // Marcar tipo
        foreach ($subFolders as $subFolder) {
            $subFolder->thetype = 'folder';
        }


        $resultado = array(
            'folder'=>$folder,
            'subFolders'=>$subFolders,
            'multimedias' => $multimedias,
            'multimediasIds' => $multimediasIds,
            'permission'=>$permission
        );

        return $resultado;

    }









    public function getPDF($courseDayId)
{
    Log::info('el ID pasado: ' . $courseDayId);

    // Busca el archivo en base al ID
    $sesion = FolderArchive::where('id', $courseDayId)->first();

    // Log de la ruta completa del archivo en la base de datos
    Log::info('ruta: ' . $sesion->archive);

    // Decodifica el JSON de la columna archive
    $dataArray = json_decode($sesion->archive, true);

    $result = [];

    // Recorre cada item en el array decodificado
    foreach ($dataArray as $item) {
        if (isset($item['download_link'])) {
            $downloadLink = $item['download_link'];

            // Reemplaza 'user-post-videos/' con una cadena vacía para obtener la ruta relativa correcta
            $correctedPath = str_replace('user-post-videos/', '', $downloadLink);

            // Agrega la ruta corregida al array
            $result[] = $correctedPath;

            // Log de la ruta corregida
            Log::info('Ruta corregida: ' . $correctedPath);
        }
    }

    // Asegúrate de que hay al menos un archivo en $result
    if (!empty($result)) {
        $filePath = storage_path("app/public/user-post-videos/" . $result[0]);

        // Log de la ruta completa del archivo que intentas cargar
        Log::info("Ruta completa: " . $filePath);

        // Verifica si el archivo existe antes de intentar leerlo
        if (File::exists($filePath)) {
            $file = File::get($filePath);

            // Crea la respuesta para enviar el archivo PDF al navegador
            $response = Response::make($file, 200);
            $response->header('Content-Type', 'application/pdf');
            return $response;
        } else {
            // Log de error si el archivo no existe
            Log::error('El archivo no existe en la ruta: ' . $filePath);
            return response()->json(['error' => 'Archivo no encontrado'], 404);
        }
    } else {
        // Log de error si no se encontraron rutas en el array
        Log::error('No se encontró ninguna ruta de archivo válida en el archivo JSON.');
        return response()->json(['error' => 'No se encontró el archivo PDF'], 404);
    }
}









    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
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






    public function createFolderContentImage(Request $request){



        if ($request->get('image')) {
            $img = $request->get('image');
            $img = str_replace('data:image/jpeg;base64,', '', $img);
            $img = str_replace(' ', '+', $img);
            $img = base64_decode($img);
            $imageName = date('mdYHis') . uniqid() . '.jpeg';
            Storage::disk('public')->put('user-post-videos/' . $imageName, $img);
            $path = "user-post-videos/" . $imageName;
            $request->merge(['image' => $path]);

            // compress and optimize uploaded image
            // the compressed image overwrites automatically the original image path

            //$fullimagePath = public_storage_path($path);//ANTERIOR
            $fullimagePath = Storage::url($path);
            if(file_exists($fullimagePath)) {
                $this->compressImage($fullimagePath, $fullimagePath, config('app.compressed_images_quality'));
            }
        }


        $nuevo = FolderArchive::create([
            "folder_id" => $request->folderId,
            "archive" => json_encode([
                [
                    "download_link" => $request->get('image'), // Usar la URL del archivo en lugar del nombre de la ruta
                    "original_name" => $imageName // Usar el nombre original del archivo
                ]
            ])
        ]);
    
        $nuevo->save();
        Log::info($nuevo);

        $resultado = array(
            'state' => 'UPLOADED',//
            'nuevoContenido' => $nuevo,
        );
        return $resultado;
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
     * Otorga permisos automáticamente a todos los participantes del proyecto
     * cuando se crea una nueva carpeta
     */
    private function grantFolderAccessToAllParticipants($newFolder) {
        $projectId = $newFolder->project_id;
        $folderId = $newFolder->id;
        
        Log::info("Otorgando permisos automáticos para nueva carpeta ID: {$folderId} en proyecto ID: {$projectId}");

        // Obtener todos los participantes del proyecto (excluyendo al creador)
        $project = Project::find($projectId);
        $userProjects = UserProject::where('project_id', $projectId)
            ->where('state', 2)
            ->where('user_id', '!=', $project->user_creator_id)
            ->get();

        if ($userProjects->isEmpty()) {
            Log::info("No se encontraron participantes para otorgar permisos automáticos");
            return;
        }

        $permissionsToCreate = [];
        foreach ($userProjects as $userProject) {
            // Otorgar permisos a las carpetas padre para permitir navegación
            if ($newFolder->folder_id !== null) {
                $this->grantParentFolderPermissions($folderId, $userProject->id);
            }
            
            // Crear permiso básico (lectura) para la nueva carpeta
            $existingPermission = FolderPermission::where('folder_id', $folderId)
                ->where('user_project_id', $userProject->id)
                ->first();
                
            if (!$existingPermission) {
                $permissionsToCreate[] = [
                    'folder_id' => $folderId,
                    'user_project_id' => $userProject->id,
                    'permission' => 1, // Solo lectura por defecto
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                
                Log::info("Permiso básico será otorgado al usuario project ID: {$userProject->id}");
            }
        }

        // Insertar permisos en lote
        if (!empty($permissionsToCreate)) {
            FolderPermission::insert($permissionsToCreate);
            Log::info("Se otorgaron permisos básicos a " . count($permissionsToCreate) . " participantes del proyecto");
        }
    }

    /**
     * Obtiene las carpetas raíz del proyecto que tienen permisos 2 o 3 (en su subárbol)
     * Método compatible con MySQL 5.7 (sin WITH RECURSIVE)
     */
    private function getAccessibleRootFolders($projectId, $userProjectId)
    {
        $accessibleRoots = collect();
        
        // Obtener todas las carpetas raíz del proyecto
        $rootFolders = Folder::where('project_id', $projectId)
            ->whereNull('folder_id')
            ->get();
        
        foreach ($rootFolders as $rootFolder) {
            // Para cada carpeta raíz, verificar si el usuario tiene permisos 2/3 en ella o algún descendiente
            if ($this->hasPermissionInSubtree($rootFolder->id, $userProjectId, [2, 3])) {
                $accessibleRoots->push($rootFolder->id);
            }
        }
        
        return $accessibleRoots;
    }
    
    /**
     * Obtiene las subcarpetas directas que tienen permisos 2 o 3 (ellas o algún descendiente)
     * Método compatible con MySQL 5.7 (sin WITH RECURSIVE)
     */
    private function getAccessibleChildFolders($folderId, $userProjectId)
    {
        $accessibleChildren = collect();
        
        // Obtener todas las subcarpetas directas
        $childFolders = Folder::where('folder_id', $folderId)->get();
        
        foreach ($childFolders as $childFolder) {
            // Verificar si el usuario tiene permisos 2/3 en esta carpeta o algún descendiente
            if ($this->hasPermissionInSubtree($childFolder->id, $userProjectId, [2, 3])) {
                $accessibleChildren->push($childFolder->id);
            }
        }
        
        return $accessibleChildren;
    }
    
    /**
     * Verifica recursivamente si un usuario tiene permisos específicos en una carpeta o sus descendientes
     * Método compatible con MySQL 5.7 (sin WITH RECURSIVE)
     */
    private function hasPermissionInSubtree($folderId, $userProjectId, $permissions)
    {
        // Verificar permiso directo en esta carpeta
        $hasDirectPermission = FolderPermission::where('folder_id', $folderId)
            ->where('user_project_id', $userProjectId)
            ->whereIn('permission', $permissions)
            ->exists();
            
        if ($hasDirectPermission) {
            return true;
        }
        
        // Verificar en subcarpetas (recursivo)
        $childFolders = Folder::where('folder_id', $folderId)->get();
        
        foreach ($childFolders as $childFolder) {
            if ($this->hasPermissionInSubtree($childFolder->id, $userProjectId, $permissions)) {
                return true;
            }
        }
        
        return false;
    }
}
