<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PNChats;
use App\Models\MensajesPNChat;
use App\Models\PNMensajesNuevos;
use App\Models\UsuariosPNChat;

use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

use App\Models\BlockedUser;



use App\Models\User;


use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\PushNotifications;

use App\Http\Controllers\Api\NotificationsNuevasController;
use App\Http\Controllers\TranslationsController; 
use App\Jobs\SendDeletePNChatMessageNotificationJob;
use App\Jobs\SendPNChatNotificationJob;


class ProjectNormalChatsController extends Controller
{
    public function index(){
        //Log::info('llega al index:');
    }

    public function listado(Request $request){

    // Obtener todos los IDs de usuarios bloqueados y los que me han bloqueado en una sola consulta
     $combinedBlockedIds = BlockedUser::select('user_blocked_id as id')
     ->where('user_id', Auth::id())
     ->union(
         BlockedUser::select('user_id as id')
             ->where('user_blocked_id', Auth::id())
     )
     ->distinct()
     ->pluck('id'); // Pluck para obtener los IDs únicos

     // Obtener chats distintos cuyos user_id están en la combinación
     $distinctChatIds = UsuariosPnChat::whereIn('user_id', $combinedBlockedIds)
     ->distinct()
     ->pluck('pn_chat_id');

        $chatIds=UsuariosPNChat::where('user_id',Auth::id())->distinct()->pluck('pn_chat_id')->toArray();
        $chats = PNChats::whereIn('id',$chatIds)->whereNotIn('id',$distinctChatIds)->where('project_id',$request->projectId)->orderBy('updated_at', 'desc')->get();
            foreach($chats as $chat){

                $hora = MensajesPNChat::where('pn_chat_id', $chat->id)->orderBy('created_at', 'desc')->first();
                $translationsController = new TranslationsController();
                if($hora!=null && $request->language_code!='en' && $hora->texto!=null){
                    
        
                      //  $translation = $translationsController->obtainTranslatePnChat($hora, $request->language_code);
                      //  Log::info('traduccion devuelta');
                      //  Log::info($translation);
                      //  if (!empty($translation)) {
                      //      $hora->texto = $translation['texto'];
                      //  }
                    }

                $chat->mensajes_nuevos=PNMensajesNuevos::where('user_id',Auth::id())->where('pn_chat_id',$chat->id)->count();
                $chat->ultimo_mensaje = $hora;
                $chat->otherUser=UsuariosPNChat::where('pn_chat_id',$chat->id)->where('user_id','!=',Auth::id())->first();
            }


           // Log::info($chats);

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
        return PNChats::where('id', $id)->get();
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



        
        $userschat1=UsuariosPNChat::where('user_id',$seller_id)->distinct()->pluck('pn_chat_id')->toArray();
        $userschat2=UsuariosPNChat::where('user_id',Auth::id())->whereIn('pn_chat_id',$userschat1)->first();


        //Log::info($userschat2);

        if($userschat2==null){//si es nulo esque no hay ningun chat entre estos dos usuario (asi que lo creamos y luego le redireccionamos a el)
            $thechat=PNChats::create([
                "nombre"=>'chat de usuarios-'.Auth::id().'-'.$seller_id,

            ]);
            $thechat->save();
           // Log::info($thechat);

            $uschat=UsuariosPNChat::create([
                "user_id"=>$seller_id,
                "pn_chat_id"=>$thechat->id,
            ]);
            $uschat->save();
    
            $uschat=UsuariosPNChat::create([
                "user_id"=>Auth::id(),
                "pn_chat_id"=>$thechat->id,
            ]);
            $uschat->save();


        }
        else{

            $uschat=$userschat2;
        }
        
        

        

        return $uschat;



    }


    //----------------------------------------------------------------

    public function obtainFirstsProjectChats(Request $request){
       // Log::info("obtainFirstsProjectChats");
     //   Log::info($request->all());
     //   Log::info(Auth::id());

     // Obtener todos los IDs de usuarios bloqueados y los que me han bloqueado en una sola consulta
     $combinedBlockedIds = BlockedUser::select('user_blocked_id as id')
     ->where('user_id', Auth::id())
     ->union(
         BlockedUser::select('user_id as id')
             ->where('user_blocked_id', Auth::id())
     )
     ->distinct()
     ->pluck('id'); // Pluck para obtener los IDs únicos

     // Obtener chats distintos cuyos user_id están en la combinación
     $distinctChatIds = UsuariosPnChat::whereIn('user_id', $combinedBlockedIds)
     ->distinct()
     ->pluck('pn_chat_id');

        $chatIds=UsuariosPNChat::where('user_id',Auth::id())->distinct()->pluck('pn_chat_id')->toArray();
      //  Log::info($chatIds);
        $chats = PNChats::whereIn('id',$chatIds)->whereNotIn('id',$distinctChatIds)->where('project_id',$request->projectId)->orderBy('updated_at', 'desc')->take(7)->get();
      //  Log::info($chats);
      //  Log::info("---------------------------");
        foreach($chats as $chat){
            $hora = MensajesPNChat::where('pn_chat_id', $chat->id)->orderBy('created_at', 'desc')->first();
            $chat->mensajes_nuevos=PNMensajesNuevos::where('user_id',Auth::id())->where('pn_chat_id',$chat->id)->count();
            $chat->ultimo_mensaje = $hora;
            $chat->otherUser=UsuariosPNChat::where('pn_chat_id',$chat->id)->where('user_id','!=',Auth::id())->first();
        }
       // Log::info($chats);

        return $chats;

    }









    public function añadirMensaje($chat_id,Request $request) {
        //Log::info('ENTRO EN AÑADIR MENSAJE');
       // Log::info('----------------------------------');
       // Log::info($request);

       $translationsController = new TranslationsController();

        $response=null;
        if ($request->filled('audiobase64')) {

          //  Log::info('ENTRO EN IF DE AUDIO');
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
    
                //Log::info('Archivo de audio guardado en la ruta: ' . $path);
    
                // Guardamos el mensaje en la base de datos con el enlace de descarga del audio
                $mensaje = MensajesPNChat::create([
                    'texto' => $request->texto,
                    'user_id' => \Auth::id(),
                    'pn_chat_id' => $chat_id,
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


                $chat = PNChats::where('id', $chat_id)->first();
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
                        'tipoNotificacion'=>'PNChatNotificacion',
                        'avatar'=>$mensaje->avatar,
                    ]
                );*/


                //Log::info($msg_payload);

                    Log::info("DESPUES");

                    $users =  UsuariosPNChat::where('pn_chat_id', $chat_id)->get();

                    foreach($users as $user) {
                        if($user->user_id != \Auth::id()) {
                            PNMensajesNuevos::create([
                                'user_id' => $user->user_id,
                                'pn_chat_id' => $chat_id,
                                'mensajes_pn_chat_id' => $mensaje->id
                            ]);
                        }
                    }


                    $current_date_time = Carbon::now()->toDateTimeString(); // Produces something like "2019-03-11 12:25:00
                    $chat->updated_at=$current_date_time;
                    $chat->save();

                    $usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_pn_chats where pn_chat_id='.$chat_id.') AND id_usuario !='.\Auth::id());
                    
                    Log::info("APUNTO DE ENVIAR NOTIFICACIONES");




                    if(collect($usuarios)->isNotEmpty()){

                         $usuarioDestinatario=User::where('id',$usuarios[0]->id_usuario)->first();
                
                        $translation = $translationsController->traduccionSimple('Envió un AUDIO',$request->language_code,$usuarioDestinatario->languaje);

                        $msg_payload = array(
                            'mtitle' => $mensaje->user_name,
                            'mdesc' => $translation,//$request->texto,
                            'data' => [
                                'id'=>$chat_id,
                                'nombre'=>$chat->nombre,
                                'mensaje' => $flattened_message,
                                'tipoNotificacion'=>'PNChatNotificacion',
                                'avatar'=>$mensaje->avatar,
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

           // Log::info('ENTRO EN IF DE ARCHIVE');

            $archive=$request->archive;
           // Log::info("ffff");
           // Log::info($archive);
           // Log::info(">>>>");


            $originalName = $request->pdfData[0];//$archive->getClientOriginalName();
            //$path = 'user-post-chats/' . date('mdYHis') . uniqid() . '.pdf';
            $path = $request->archive;
           // Storage::disk('public')->put($path, file_get_contents($archive));


           // Log::info('NOMBRE:');
          //  Log::info($request->pdfData[0]);
            $tam=$request->pdfData[1];
         //   Log::info('-------');
           
         
            $mensaje = MensajesPNChat::create([
                'texto' => $request->texto,
                'user_id' => \Auth::id(),
                'pn_chat_id' => $chat_id,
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
           

            $chat = PNChats::where('id', $chat_id)->first();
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



            
            Log::info("DESPUES");
            $users =  UsuariosPNChat::where('pn_chat_id', $chat_id)->get();

            foreach($users as $user) {
                if($user->user_id != \Auth::id()) {
                    PNMensajesNuevos::create([
                        'user_id' => $user->user_id,
                        'pn_chat_id' => $chat_id,
                        'mensajes_pn_chat_id' => $mensaje->id
                    ]);
                }
            }



            $current_date_time = Carbon::now()->toDateTimeString(); // Produces something like "2019-03-11 12:25:00
            $chat->updated_at=$current_date_time;
            $chat->save();



            

            $usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_pn_chats where pn_chat_id='.$chat_id.') AND id_usuario !='.\Auth::id());
                    
            Log::info("APUNTO DE ENVIAR NOTIFICACIONES");



            if(collect($usuarios)->isNotEmpty()){

                $usuarioDestinatario=User::where('id',$usuarios[0]->id_usuario)->first();
                
                $translation = $translationsController->traduccionSimple('Envió un PDF',$request->language_code,$usuarioDestinatario->languaje);

            // Flatten $data into a string representation (e.g., json_encode it)
            $flattened_message = json_encode($data);
            $msg_payload = array(
                'mtitle' => $mensaje->user_name,
                'mdesc' => $translation,
                'data' => [
                    'id'=>$chat_id,
                    'nombre'=>$chat->nombre,
                    'mensaje' => $flattened_message,
                    'tipoNotificacion'=>'PNChatNotificacion',
                    'avatar'=>$mensaje->avatar,
                ]
            );
            Log::info($msg_payload);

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



















        }
        else if($request->filled('imagen')){
            $img=$request->imagen;
            $img = str_replace('data:image/jpeg;base64,', '', $img);
            $img = str_replace(' ', '+', $img);
            $img=base64_decode($img);
            $imageName =date('mdYHis') . uniqid() .'.jpeg';
            //Storage::disk('local')->put('chats/'.$imageName, $img);
            //$path="chats/".$imageName;
            Storage::disk('public')->put('user-post-chats/' . $imageName, $img);
            $path="user-post-chats/".$imageName;
            //Log::info($path);
            $mensaje = MensajesPNChat::create([
                'texto' => $request->texto,
                'user_id' => \Auth::id(),
                'pn_chat_id' => $chat_id,
                'imagen'=>$path,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $response=$mensaje;
            $user=User::where('id', $mensaje->user_id)->first();
            $mensaje->avatar = $user->avatar;


            $chat = PNChats::where('id', $chat_id)->first();


            $usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_pn_chats where pn_chat_id='.$chat_id.') AND id_usuario !='.\Auth::id());
                    
            Log::info("APUNTO DE ENVIAR NOTIFICACIONES");



            if(collect($usuarios)->isNotEmpty()){


                $usuarioDestinatario=User::where('id',$usuarios[0]->id_usuario)->first();
            $translation = $translationsController->traduccionSimple('Envió una imagen',$request->language_code,$usuarioDestinatario->languaje);

                $msg_payload = array(
                    'mtitle' => $mensaje->user_name,
                    'mdesc' => $translation,
                    'data' => [
                        'id'=>$chat_id,
                        'nombre'=>$chat->nombre,
                        'mensaje' => $mensaje,
                        'tipoNotificacion'=>'PNChatNotificacion',
                        'avatar'=>$mensaje->avatar,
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



































            
        }else{
            $mensaje = MensajesPNChat::create([
                'texto' => $request->texto,
                'user_id' => \Auth::id(),
                'pn_chat_id' => $chat_id,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            
            

            

            /*$chat = PNChats::where('id', $chat_id)->first();
            $user=User::where('id', $mensaje->user_id)->first();
            $mensaje->avatar = $user->avatar;
            $mensaje->user_name = $user->name;




            if($mensaje) {

                $chat = PNChats::where('id', $chat_id)->first();
    
                $msg_payload = array(
                    'mtitle' => $mensaje->user_name,
                    'mdesc' => $request->texto,
                    'data' => [
                        'id'=>$chat_id,
                        'nombre'=>$chat->nombre,
                        'mensaje' => $mensaje,
                        'tipoNotificacion'=>'PNChatNotificacion',
                        'avatar'=>$mensaje->avatar,
                    ]
                );
    
              //  Log::info('llego1');
                $users =  UsuariosPNChat::where('pn_chat_id', $chat_id)->get();
    
              //  Log::info($users);
              //  Log::info('llego2');
              //  Log::info($chat_id);
             //   Log::info($mensaje->id);
                foreach($users as $user) {
                    if($user->user_id != \Auth::id()) {
                        PNMensajesNuevos::create([
                            'user_id' => $user->user_id,
                            'pn_chat_id' => $chat_id,
                            'mensajes_pn_chat_id' => $mensaje->id
                        ]);
                    }
                }
               // Log::info('llego3');
    
                $current_date_time = Carbon::now()->toDateTimeString(); // Produces something like "2019-03-11 12:25:00
                $chat->updated_at=$current_date_time;
                $chat->save();
    
                $usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_pn_chats where pn_chat_id='.$chat_id.') AND id_usuario !='.\Auth::id());
                if($usuarios){
                    //$response = PushNotifications::sendNotifications($usuarios, $msg_payload);
                    $nc=new NotificationsNuevasController();
                    //$theUsuario=UsuariosChat::where('chat_id', $chat_id)->where('user_id','!=',\Auth::id())->first();
                    //Log::info($usuarios[0]->id_usuario);
                    //$nc->sendChatNotification($usuarios[0]->id_usuario,'Nuevo mensaje','Nuevo mensaje');
    
                    $nc->sendChatNotification($usuarios[0]->id_usuario,$msg_payload);
    
                   // $response ='hola';
                    return response()->json([
                        'response' => $response,
                        'users'=>$usuarios
                    ]);
                } else {
                    return response()->json([
                        'response' => 'No hay tokens'
                    ]);
                }
    
            } else {
                return response()->json([
                    'response' => 'No se ha podido añadir el mensaje'
                ]);
            }

*/


            $mensaje->save();
            //$translations = $translationsController->createPnMessage($mensaje,$request->language_code);

        }


        $user=User::where('id', $mensaje->user_id)->first();
        $mensaje->avatar = $user->avatar;
        $mensaje->user_name = $user->name;
        $response=$mensaje;

        if($mensaje) {

            $chat = PNChats::where('id', $chat_id)->first();

           /* $msg_payload = array(
                'mtitle' => $mensaje->user_name,
                'mdesc' => $request->texto,
                'data' => [
                    'id'=>$chat_id,
                    'nombre'=>$chat->nombre,
                    'mensaje' => $mensaje,
                    'tipoNotificacion'=>'PNChatNotificacion',
                    'avatar'=>$mensaje->avatar,
                ]
            );*/

          //  Log::info('llego1');
            $users =  UsuariosPNChat::where('pn_chat_id', $chat_id)->get();

          //  Log::info($users);
          //  Log::info('llego2');
          //  Log::info($chat_id);
         //   Log::info($mensaje->id);
            foreach($users as $user) {
                if($user->user_id != \Auth::id()) {
                    PNMensajesNuevos::create([
                        'user_id' => $user->user_id,
                        'pn_chat_id' => $chat_id,
                        'mensajes_pn_chat_id' => $mensaje->id
                    ]);
                }
            }
           // Log::info('llego3');

            $current_date_time = Carbon::now()->toDateTimeString(); // Produces something like "2019-03-11 12:25:00
            $chat->updated_at=$current_date_time;
            $chat->save();

            $usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_pn_chats where pn_chat_id='.$chat_id.') AND id_usuario !='.\Auth::id());
            if(collect($usuarios)->isNotEmpty()){

                $usuarioDestinatario=User::where('id',$usuarios[0]->id_usuario)->first();
            
               // $translation = $translationsController->traduccionSimple($request->texto,$request->language_code,$usuarioDestinatario->languaje);
                //Log::info($translation);

                $msg_payload = array(
                    'mtitle' => $mensaje->user_name,
                    'mdesc' => /*$translation,*/$request->texto,
                    'data' => [
                        'id'=>$chat_id,
                        'nombre'=>$chat->nombre,
                        'mensaje' => $mensaje,
                        'tipoNotificacion'=>'PNChatNotificacion',
                        'avatar'=>$mensaje->avatar,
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

        } else {
            return response()->json([
                'response' => 'No se ha podido añadir el mensaje'
            ]);
        }
    }






    public function deletePNChatMessage(Request $request){

        $chatMessId = $request->messageId;
        Log::info($chatMessId);
        $chatId = MensajesPNChat::where('id', $chatMessId)->value('pn_chat_id');
        try {
            // Iniciar transacción para evitar inconsistencias
            DB::beginTransaction();
            DB::table('pn_mensajes_nuevos')->where('mensajes_pn_chat_id', $chatMessId)->delete();
            DB::table('mensajes_pn_chat')->where('id', $chatMessId)->delete();
            // Confirmar la transacción
            DB::commit();

            //-----------------------------------
            $userIds = DB::table('usuarios_pn_chats')
                ->where('pn_chat_id', $chatId)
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
                        'tipoNotificacion' => 'PNChatMessDeleteNotificacion',
                    ]
                ];

                

                /*foreach ($tokens as $token) {
                    $usuarioDestinatarioId = $token->id_usuario;
                    app(NotificationsNuevasController::class)->sendDeleteChatMessageNotifications(
                        $usuarioDestinatarioId,
                        $chatId,
                        $chatMessId,
                        'PNChatMessDeleteNotificacion'
                    );
                }*/

                foreach ($tokens as $token) {
                    SendDeletePNChatMessageNotificationJob::dispatch(
                        $token->id_usuario,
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


     public function deletePNChat(Request $request){

        
        $pnChat=PnChats::where('id',$request->id)->first();

        if(!$pnChat){
            return response()->json([
                'state' => 'CHAT_NOT_EXIST'        
            ]);
        }
        
        
        //Eliminar notificaciones de esos chats
        DB::table('pn_mensajes_nuevos')->where('pn_chat_id', $request->id)->delete();

        //Eliminar mensajes de esos chats
        DB::table('mensajes_pn_chat')->where('pn_chat_id', $request->id)->delete();

        //Eliminar TODAS las relaciones de usuarios en esos chats (no solo del usuario actual)
        DB::table('usuarios_pn_chats')->where('pn_chat_id', $request->id)->delete();

        //Eliminar los chats PN
        DB::table('pn_chats')->where('id', $request->id)->delete();

        return response()->json([
            'state' => 'CHAT_DELETED'        
        ]);

        
    }
    

}
