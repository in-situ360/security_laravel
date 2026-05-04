<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;
use App\Models\PGChats;
use App\Models\MensajesPGChat;
use App\Models\PGMensajesNuevos;
use App\Models\UsuariosPGChat;

use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

use App\Models\User;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\PushNotifications;

use App\Http\Controllers\Api\NotificationsNuevasController;
use App\Http\Controllers\TranslationsController; 
use App\Jobs\PGSendDeleteChatMessageNotificationJob;
use App\Jobs\SendPNChatNotificationJob;

class ProjectGroupChatsController extends Controller
{


    public function index(){

    }


    public function listado(Request $request){
        //Log::info('llega al index:');

        $chatIds=UsuariosPGChat::where('user_id',Auth::id())->distinct()->pluck('pg_chat_id')->toArray();
        $chats = PGChats::whereIn('id',$chatIds)->where('project_id',$request->projectId)->orderBy('updated_at', 'desc')->get();
            foreach($chats as $chat){

                $hora = MensajesPGChat::where('pg_chat_id', $chat->id)->orderBy('created_at', 'desc')->first();

                $translationsController = new TranslationsController();

                if($request->language_code!='en'){

                    
                    $translation = $translationsController->obtainTranslateNamePgChat($chat, $request->language_code);
                        Log::info('traduccion devuelta');
                        Log::info($translation);
                        if (!empty($translation)) {
                            $chat->nombre = $translation['nombre'];
                        }
                }


                if($hora!=null && $request->language_code!='en' && $hora->texto!=null){
                    
        
                        $translation = $translationsController->obtainTranslatePgChat($hora, $request->language_code);
                        Log::info('traduccion devuelta');
                        Log::info($translation);
                        if (!empty($translation)) {
                            $hora->texto = $translation['texto'];
                        }
                    }

                $chat->mensajes_nuevos=PGMensajesNuevos::where('user_id',Auth::id())->where('pg_chat_id',$chat->id)->count();
                $chat->ultimo_mensaje = $hora;

                //obtengo el ultimo usuario en enviar un mensaje
                $mc=MensajesPGChat::where('pg_chat_id',$chat->id)->orderBy('created_at', 'desc')->first();
                Log::info('ULTIMO MENSAJE');
                Log::info($mc);
                $otherUser=null;
                if($mc!=null){
                    Log::info('ENTRO');
                    Log::info($chat->id);
                    Log::info(UsuariosPGChat::where('pg_chat_id',$chat->id)->get());
                    Log::info('----------');
               
                    $otherUser=UsuariosPGChat::where('pg_chat_id',$chat->id)->where('user_id',$mc->user_id)->first();
                    Log::info('EL OTRO USUARIO');
                    Log::info($otherUser);
                }

                $chat->otherUser=$otherUser;
            }


            Log::info($chats);

        return $chats;
    }

    public function store($chat_id,Request $request){
        /*$corral=PNChats::create($request->all());

        $usuarioChat = UsuariosPNChat::create([
            'corral_id' => $corral->id,
            'user_id' => \Auth::id()
        ]);

        if($usuarioChat) {
            return response()->json([
                'message' => 'Successfully join chat!'], 201);
        } else {
            return response()->json([
                'message' => 'Error join corral!'], 500);
        }*/
        return $this->añadirMensaje($chat_id,$request);
    }

    public function show($id){
        return PGChats::where('id', $id)->get();
    }

    public function update(Request $request, Chats $chat){
        $chat->fill($request->all())->save();
        return $chat;
    }

    public function destroy($id,PNChats $chat){
        $chat->delete();
        return response()->json(['corral'=>'Borrado correctamente']);
    }


    public function goCreateChat($seller_id){


        //Log::info(Auth::id());
       // Log::info($seller_id);



        
        $userschat1=UsuariosPGChat::where('user_id',$seller_id)->distinct()->pluck('pg_chat_id')->toArray();
        $userschat2=UsuariosPGChat::where('user_id',Auth::id())->whereIn('pg_chat_id',$userschat1)->first();


        //Log::info($userschat2);

        if($userschat2==null){//si es nulo esque no hay ningun chat entre estos dos usuario (asi que lo creamos y luego le redireccionamos a el)
            $thechat=PGChats::create([
                "nombre"=>'chat de usuarios-'.Auth::id().'-'.$seller_id,

            ]);
            $thechat->save();
         //   Log::info($thechat);

            $uschat=UsuariosPGChat::create([
                "user_id"=>$seller_id,
                "pg_chat_id"=>$thechat->id,
            ]);
            $uschat->save();
    
            $uschat=UsuariosPGChat::create([
                "user_id"=>Auth::id(),
                "pg_chat_id"=>$thechat->id,
            ]);
            $uschat->save();


        }
        else{

            $uschat=$userschat2;
        }
        
        

        

        return $uschat;



    }


    //----------------------------------------------------------------

    









    public function añadirMensaje($chat_id,Request $request) {
        Log::info('ENTRO EN AÑADIR MENSAJE');
        Log::info('----------------------------------');
        Log::info($request);
        $translationsController = new TranslationsController();
        

        $response=null;
        if ($request->filled('audiobase64')) {

            Log::info('ENTRO EN IF DE AUDIO');
            $base64Audio = $request->audiobase64;
    
            try {
                // Decodificar la cadena base64 directamente (sin prefijo 'data:audio/mp3;base64,')
                $decodedAudio = base64_decode($base64Audio);
    
                // Verificamos que la decodificación fue exitosa
                if ($decodedAudio === false) {
                    throw new \Exception('Error al decodificar el audio base64.');
                }
    
                // Generamos el nombre y la ruta del archivo
                $path = 'user-post-chats/' . date('mdYHis') . uniqid() . '.mp3';
    
                // Guardamos el archivo en el almacenamiento público
                Storage::disk('public')->put($path, $decodedAudio);
    
                Log::info('Archivo de audio guardado en la ruta: ' . $path);
    
                // Guardamos el mensaje en la base de datos con el enlace de descarga del audio
                $mensaje = MensajesPGChat::create([
                    'texto' => $request->texto,
                    'user_id' => \Auth::id(),
                    'pg_chat_id' => $chat_id,
                    "archive_audio" => json_encode([
                        [
                            "download_link" => $path, // Usamos la URL del archivo en lugar del nombre de la ruta
                            "original_name" => 'audio.mp3' // Nombre del archivo
                        ]
                    ]),
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                $response = $mensaje;


                $chat = PGChats::where('id', $chat_id)->first();
                $user=User::where('id', $mensaje->user_id)->first();
                $mensaje->avatar = $user->avatar;
                $mensaje->user_name = $user->name;



                $data = [
                    'user_id' => \Auth::id(),
                    'chat_id' => $chat_id,
                    'mensaje_id' =>$mensaje->id,
                    'archive_audio' => json_encode([
                        [
                            'download_link' => $path, // Using the URL of the file
                            'original_name' => 'audio.mp3' // Name of the file
                        ]
                    ]),
                    'urlarchiveaudio' => url('storage/' . $path),
                    'avatar'=>$user->avatar,
                    'audiobase64' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];


                // Flatten $data into a string representation (e.g., json_encode it)
                $flattened_message = json_encode($data);

              /*  $msg_payload = array(
                    'mtitle' => $mensaje->user_name,
                    'mdesc' => $request->texto,
                    'data' => [
                        'id'=>$chat_id,
                        'nombre'=>$chat->nombre,
                        'mensaje' => $flattened_message,
                        'tipoNotificacion'=>'PGChatNotificacion',
                        'avatar'=>$mensaje->avatar,
                    ]
                );*/



                $users =  UsuariosPGChat::where('pg_chat_id', $chat_id)->get();

                    foreach($users as $user) {
                        if($user->user_id != \Auth::id()) {
                            PGMensajesNuevos::create([
                                'user_id' => $user->user_id,
                                'pg_chat_id' => $chat_id,
                                'mensajes_pg_chat_id' => $mensaje->id
                            ]);
                        }
                    }


                    $current_date_time = Carbon::now()->toDateTimeString(); // Produces something like "2019-03-11 12:25:00
                    $chat->updated_at=$current_date_time;
                    $chat->save();

                    $usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_pg_chats where pg_chat_id='.$chat_id.') AND id_usuario !='.\Auth::id());


                    if(collect($usuarios)->isNotEmpty()){


                        $usuarioDestinatario=User::where('id',$usuarios[0]->id_usuario)->first();
                
                        $translation = $translationsController->traduccionSimple('Envió un AUDIO',$request->language_code,$usuarioDestinatario->languaje);


                        $chatImage="";
                        if(!empty($chat->imagen)) {
                            $chatImage= url('storage/' . $chat->imagen);
                        }

                        $msg_payload = array(
                            'mtitle' => $mensaje->user_name,
                            'mdesc' => $translation,//$request->texto,
                            'data' => [
                                'id'=>$chat_id,
                                'nombre'=>$chat->nombre,
                                'mensaje' => /*$translation,*/$flattened_message,
                                'tipoNotificacion'=>'PGChatNotificacion',
                                'avatar'=>$chatImage,//$mensaje->avatar,
                                'mensaje_id'=>$mensaje->id,
                            ]
                        );

                        //$nc=new NotificationsNuevasController();
                        //$nc->sendChatNotification($usuarios[0]->id_usuario,$msg_payload);
                        SendPNChatNotificationJob::dispatch($usuarios[0]->id_usuario, $msg_payload)->onQueue('notifications');

                    // $response ='hola';
                        return response()->json([
                            'response' => $response,
                            'users'=>$usuarios
                        ]);
                    } else {
                        return response()->json([
                            'response' => $response
                        ]);
                    }





    
            } catch (\Exception $e) {
                Log::error('Error al procesar el audio base64: ' . $e->getMessage());
            }
        }
        else if($request->filled('archive')){

            Log::info('ENTRO EN IF DE ARCHIVE');

            $archive=$request->archive;
            Log::info("ffff");
            Log::info($archive);
            Log::info(">>>>");


            $originalName = $request->pdfData[0];//$archive->getClientOriginalName();
            //$path = 'user-post-chats/' . date('mdYHis') . uniqid() . '.pdf';//(/*$archive->getClientOriginalExtension()*/);
            //Storage::disk('public')->put($path, file_get_contents($archive));
            $path = $request->archive;


            Log::info('NOMBRE:');
            Log::info($request->pdfData[0]);
            $tam=$request->pdfData[1];
            Log::info('-------');
           
         
            $mensaje = MensajesPGChat::create([
                'texto' => $request->texto,
                'user_id' => \Auth::id(),
                'pg_chat_id' => $chat_id,
                "archive" => json_encode([
                        [
                            "download_link" => $path, // Usar la URL del archivo en lugar del nombre de la ruta
                            "original_name" => $request->pdfData[0],   // Nombre del archivo
                            "file_size" =>  $tam
                        ]
                        ]),
                'created_at' => now(),
                'updated_at' => now()
            ]);
            $response=$mensaje;
           


            $chat = PGChats::where('id', $chat_id)->first();
            $user=User::where('id', $mensaje->user_id)->first();
            $mensaje->avatar = $user->avatar;
            $mensaje->user_name = $user->name;

            $data = [
                'user_id' => \Auth::id(),
                'chat_id' => $chat_id,
                'mensaje_id' =>$mensaje->id,
                "archive" => url('storage/' . $path)
                /*[
                    "download_link" => $path, // Usar la URL del archivo en lugar del nombre de la ruta
                    "original_name" => $request->pdfData[0],   // Nombre del archivo
                    "file_size" =>  $tam
                ]*/
               ,
                "pdfdata" => 
                [
                    "name" => $request->pdfData[0], // Usar la URL del archivo en lugar del nombre de la ruta
                    "size" => $tam
                ]
                ,
                //'urlarchiveaudio' => url('storage/' . $path),
                'avatar'=>$user->avatar,
                'pdfbase64' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Flatten $data into a string representation (e.g., json_encode it)
            /*$flattened_message = json_encode($data);
            $msg_payload = array(
                'mtitle' => $mensaje->user_name,
                'mdesc' => $request->texto,
                'data' => [
                    'id'=>$chat_id,
                    'nombre'=>$chat->nombre,
                    'mensaje' => $flattened_message,
                    'tipoNotificacion'=>'PNChatNotificacion',
                    'avatar'=>$mensaje->avatar,
                ]
            );
            Log::info($msg_payload);*/
            Log::info("DESPUES");
            $users =  UsuariosPGChat::where('pg_chat_id', $chat_id)->get();

            foreach($users as $user) {
                if($user->user_id != \Auth::id()) {
                    PGMensajesNuevos::create([
                        'user_id' => $user->user_id,
                        'pg_chat_id' => $chat_id,
                        'mensajes_pg_chat_id' => $mensaje->id
                    ]);
                }
            }



            $current_date_time = Carbon::now()->toDateTimeString(); // Produces something like "2019-03-11 12:25:00
            $chat->updated_at=$current_date_time;
            $chat->save();

            $usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_pg_chats where pg_chat_id='.$chat_id.') AND id_usuario !='.\Auth::id());


            if(collect($usuarios)->isNotEmpty()){

                $usuarioDestinatario=User::where('id',$usuarios[0]->id_usuario)->first();
                
                $translation = $translationsController->traduccionSimple('Envió un PDF',$request->language_code,$usuarioDestinatario->languaje);


                $chatImage="";
                if(!empty($chat->imagen)) {
                    $chatImage= url('storage/' . $chat->imagen);
                }

            // Flatten $data into a string representation (e.g., json_encode it)
            $flattened_message = json_encode($data);
            $msg_payload = array(
                'mtitle' => $mensaje->user_name,
                'mdesc' => $translation,
                'data' => [
                    'id'=>$chat_id,
                    'nombre'=>$chat->nombre,
                    'mensaje' => $flattened_message,
                    'tipoNotificacion'=>'PGChatNotificacion',
                    'avatar'=>$chatImage,//$mensaje->avatar,
                ]
            );

               
                //$nc=new NotificationsNuevasController();
                //$nc->sendChatNotification($usuarios[0]->id_usuario,$msg_payload);
                SendPNChatNotificationJob::dispatch($usuarios[0]->id_usuario, $msg_payload)->onQueue('notifications');
            // $response ='hola';
                return response()->json([
                    'response' => $response,
                    'users'=>$usuarios
                ]);
            } else {
                return response()->json([
                    'response' => $response,
                ]);
            }


        }
        else if($request->filled('imagen')){
            $img=$request->imagen;
            $img = str_replace('data:image/jpeg;base64,', '', $img);
            $img = str_replace(' ', '+', $img);
            $img=base64_decode($img);
            $imageName =date('mdYHis') . uniqid() .'.jpeg';
            //Storage::disk('local')->put('chats/'.$imageName, $img);
            //$path="chats/".$imageName;
            //Log::info($path);
            Storage::disk('public')->put('user-post-chats/' . $imageName, $img);
            $path="user-post-chats/".$imageName;
            $mensaje = MensajesPGChat::create([
                'texto' => $request->texto,
                'user_id' => \Auth::id(),
                'pg_chat_id' => $chat_id,
                'imagen'=>$path,
                'created_at' => now(),
                'updated_at' => now()
            ]);


            $user=User::where('id', $mensaje->user_id)->first();
            $mensaje->avatar = $user->avatar;


            $chat = PGChats::where('id', $chat_id)->first();


            $usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_pg_chats where pg_chat_id='.$chat_id.') AND id_usuario !='.\Auth::id());
                    
            Log::info("APUNTO DE ENVIAR NOTIFICACIONES");



            if(collect($usuarios)->isNotEmpty()){


                $usuarioDestinatario=User::where('id',$usuarios[0]->id_usuario)->first();
                $translation = $translationsController->traduccionSimple('Envió una imagen',$request->language_code,$usuarioDestinatario->languaje);


                $chatImage="";
                if(!empty($chat->imagen)) {
                    $chatImage= url('storage/' . $chat->imagen);
                }

                $msg_payload = array(
                    'mtitle' => $mensaje->user_name,
                    'mdesc' => $translation,
                    'data' => [
                        'id'=>$chat_id,
                        'nombre'=>$chat->nombre,
                        'mensaje' => $mensaje,
                        'tipoNotificacion'=>'PGChatNotificacion',
                        'avatar'=>$chatImage,//$mensaje->avatar,
                    ]
                );
                $response=$mensaje;
                //$nc=new NotificationsNuevasController();
                //$nc->sendChatNotification($usuarios[0]->id_usuario,$msg_payload);
                SendPNChatNotificationJob::dispatch($usuarios[0]->id_usuario, $msg_payload)->onQueue('notifications');
            // $response ='hola';
                return response()->json([
                    'response' => $response,
                    'users'=>$usuarios
                ]);
            } else {
                return response()->json([
                    'response' => $response
                ]);
            }






        }else{
            $mensaje = MensajesPGChat::create([
                'texto' => $request->texto,
                'user_id' => \Auth::id(),
                'pg_chat_id' => $chat_id,
                'created_at' => now(),
                'updated_at' => now()
            ]);


            $mensaje->save();
            $response=$mensaje;
            //comentado $translations = $translationsController->createPgMessage($mensaje,$request->language_code);
        }


        $user=User::where('id', $mensaje->user_id)->first();
        $mensaje->avatar = $user->avatar;
        $mensaje->user_name = $user->name;

        if($mensaje) {

            $chat = PGChats::where('id', $chat_id)->first();

            

          //  Log::info('llego1');
            $users =  UsuariosPGChat::where('pg_chat_id', $chat_id)->get();

          //  Log::info($users);
          //  Log::info('llego2');
          //  Log::info($chat_id);
         //   Log::info($mensaje->id);
            foreach($users as $user) {
                if($user->user_id != \Auth::id()) {
                    PGMensajesNuevos::create([
                        'user_id' => $user->user_id,
                        'pg_chat_id' => $chat_id,
                        'mensajes_pg_chat_id' => $mensaje->id
                    ]);
                }
            }
           // Log::info('llego3');

            $current_date_time = Carbon::now()->toDateTimeString(); // Produces something like "2019-03-11 12:25:00
            $chat->updated_at=$current_date_time;
            $chat->save();

            $usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_pg_chats where pg_chat_id='.$chat_id.') AND id_usuario !='.\Auth::id());
            if(collect($usuarios)->isNotEmpty()){

                $usuarioDestinatario=User::where('id',$usuarios[0]->id_usuario)->first();
            
                //$translation = $translationsController->traduccionSimple($request->texto,$request->language_code,$usuarioDestinatario->languaje);
                //Log::info($translation);

                $chatImage="";
                if(!empty($chat->imagen)) {
                    $chatImage= url('storage/' . $chat->imagen);
                }

                $msg_payload = array(
                    'mtitle' => $mensaje->user_name,
                    'mdesc' => /*$translation,*/$request->texto,
                    'data' => [
                        'id'=>$chat_id,
                        'nombre'=>$chat->nombre,
                        'mensaje' => $mensaje,
                        'tipoNotificacion'=>'PGChatNotificacion',
                        'avatar'=>$chatImage,//$mensaje->avatar,
                    ]
                );

                //$nc=new NotificationsNuevasController();
                //$nc->sendChatNotification($usuarios[0]->id_usuario,$msg_payload);
                SendPNChatNotificationJob::dispatch($usuarios[0]->id_usuario, $msg_payload)->onQueue('notifications');

               // $response ='hola';
                return response()->json([
                    'response' => $response,
                    'users'=>$usuarios
                ]);
            } else {
                return response()->json([
                    'response' => $response,
                ]);
            }

        } else {
            return response()->json([
                'response' => 'No se ha podido añadir el mensaje'
            ]);
        }
    }










    public function deletePGChat(Request $request){

        
        $pGChat=PGChats::where('id',$request->id)->first();

        if(!$pGChat){
            return response()->json([
                'state' => 'CHAT_NOT_EXIST'        
            ]);
        }
        
        
        //Eliminar notificaciones de esos chats
        DB::table('pg_mensajes_nuevos')->where('pg_chat_id', $request->id)->delete();

        //Eliminar mensajes de esos chats
        DB::table('mensajes_pg_chat')->where('pg_chat_id', $request->id)->delete();

        //Eliminar TODAS las relaciones de usuarios en esos chats (no solo del usuario actual)
        DB::table('usuarios_pg_chats')->where('pg_chat_id', $request->id)->delete();

        //Eliminar los chats PN
        DB::table('pg_chats')->where('id', $request->id)->delete();

        return response()->json([
            'state' => 'CHAT_DELETED'        
        ]);

        
    }













    
    public function createChatGroup(Request $request){

        Log::info($request->all());

        $thePro=Project::where('id', $request->theProject)->first();


       
        $userId = Auth::id();
            if ($thePro->user_creator_id != $userId) {
                $now = Carbon::now()->startOfDay();
                $endDate = Carbon::parse($thePro->end_date)->startOfDay();
                if ($now->greaterThanOrEqualTo($endDate)) {
                    return [
                        'state' => 'DATE_ENDED',
                        
                    ];
                }
            }


        $userCreator = $thePro->user_creator_id;
        $subDelCreador=User::where('id',$userCreator)->first()->sub_id;

        if($subDelCreador==null || ($subDelCreador!=3 && $subDelCreador!=6)){
            if($thePro->from_project_credits!=1){
                $state='NOTALLOWED';
                $resultado = [
                    'state' => $state,
                ];
        
                return $resultado;
            }

        }

        $newPgChat=PGChats::create([
            'project_id' => $request->theProject,
            'nombre' => $request->groupName, 
            'imagen' => null, // TODAVIA NO
        ]);

        $newPgChat->save();

    

            $translationsController = new TranslationsController();
            $translations = $translationsController->createNamePgChat($newPgChat,$request->language_code);

            
    

        $participantIds = $request->participantsSelectedIds;

        // Crear un UserProject para cada ID de usuario
        foreach ($participantIds as $userId) {
            UsuariosPGChat::create([
                'user_id' => $userId,
                'pg_chat_id' => $newPgChat->id,
                
            ]);
        }

        UsuariosPGChat::create([
            'user_id' => \Auth::id(),
            'pg_chat_id' => $newPgChat->id,
            
        ]);

        $resultado = [
            'state' => 'GROUP_CREATED',
        ];

        return $resultado;

    }




    public function addUsersToChat(Request $request){

        Log::info($request->all());

        $projectId=PGChats::where('id',$request->chatId)->first()->project_id;
        $userCreator = Project::where('id', $projectId)->first()->user_creator_id;
        $subDelCreador=User::where('id',$userCreator)->first()->sub_id;

        if($subDelCreador==null || ($subDelCreador!=3 && $subDelCreador!=6)){
            $state='NOTALLOWED';
            $resultado = [
                'state' => $state,
            ];
    
            return $resultado;

        }

        $participantIds = $request->participantsSelectedIds;

        
        foreach ($participantIds as $userId) {
            UsuariosPGChat::create([
                'user_id' => $userId,
                'pg_chat_id' => $request->chatId,
            ]);
            
        }

        $resultado = [
            'state' => 'ADDED',
        ];

        return $resultado;

    }
    



    public function removeUsersOfChat(Request $request){

        Log::info($request->all());


        

        //eliminio al usuario asociado al chat de grupo



        

        $projectId=PGChats::where('id',$request->chatId)->first()->project_id;
        $userCreator = Project::where('id', $projectId)->first()->user_creator_id;
        $subDelCreador=User::where('id',$userCreator)->first()->sub_id;

        if($subDelCreador==null || ($subDelCreador!=3 && $subDelCreador!=6)){
            $state='NOTALLOWED';
            $resultado = [
                'state' => $state,
            ];
    
            return $resultado;

        }

        

        

    

            
            
    

        $participantIds = $request->participantsSelectedIds;

        //quito mensajes nuevos de dicho usuario en el chat de grupo
        foreach ($participantIds as $userId) {
            DB::table('pg_mensajes_nuevos')->where('user_id', $userId)->delete();
            DB::table('usuarios_pg_chats')->where('user_id', $userId)->where('pg_chat_id', $request->chatId)->delete();
        }

       

        $resultado = [
            'state' => 'REMOVED',
        ];

        return $resultado;

    }



    public function deletePGChatMessage(Request $request){

        $chatMessId = $request->messageId;
        Log::info($chatMessId);
        $chatId = MensajesPGChat::where('id', $chatMessId)->value('pg_chat_id');
        try {
            // Iniciar transacción para evitar inconsistencias
            DB::beginTransaction();
            // Eliminar mensajes nuevos relacionados con el chat
            DB::table('pg_mensajes_nuevos')->where('mensajes_pg_chat_id', $chatMessId)->delete();
            // Eliminar mensajes del chat relacionados
            DB::table('mensajes_pg_chat')->where('id', $chatMessId)->delete();
            // Confirmar la transacción
            DB::commit();

            //-----------------------------------
            $userIds = DB::table('usuarios_pg_chats')
                ->where('pg_chat_id', $chatId)
                ->pluck('user_id');

            $tokens = DB::table('app_tokens')
                ->whereIn('id_usuario', $userIds)
                ->get();

            if ($tokens->isNotEmpty()) {
                $usuarioDestinatarioId = $tokens[0]->id_usuario;

                $msg_payload = [
                    'mtitle' => "borrar mensaje",
                    'mdesc' => "borrar mensaje de chat",
                    'data' => [
                        'chatId' => $chatId,
                        'messId' => $chatMessId,
                        'tipoNotificacion' => 'PGChatMessDeleteNotificacion',
                    ]
                ];


                /*foreach ($tokens as $token) {
                    $usuarioDestinatarioId = $token->id_usuario;
                    app(NotificationsNuevasController::class)->sendDeleteChatMessageNotifications(
                        $usuarioDestinatarioId,
                        $chatId,
                        $chatMessId,
                        'PGChatMessDeleteNotificacion'
                    );
                }*/

                foreach ($tokens as $token) {
                    $usuarioDestinatarioId = $token->id_usuario;
                    PGSendDeleteChatMessageNotificationJob::dispatch(
                        $usuarioDestinatarioId,
                        $chatId,
                        $chatMessId
                    )->onQueue('notifications');
                }
            }

            //-----------------------------------

            return response()->json(['success' => 'Mensaje de Chat eliminado correctamente'], 200);
        } catch (\Exception $e) {
            // Si hay algún error, deshacer la transacción
            DB::rollBack();

            return response()->json(['error' => 'Error al eliminar el mensaje de chat', 'message' => $e->getMessage()], 500);
        }
    }


    public function updatePGChatImage(Request $request){


        $pGChat=PGChats::where('id',$request->chatId)->first();
        if(!$pGChat){
            $resultado = array(
            'state' => 'NOT_FOUND', 
            );
            return $resultado;
        }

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


        
        $pGChat->imagen=$request->get('image');
        $pGChat->save();

        

        $resultado = array(
            'state' => 'UPDATED',//
            'nuevoContenido' => $pGChat,
        );
        return $resultado;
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



    

}
