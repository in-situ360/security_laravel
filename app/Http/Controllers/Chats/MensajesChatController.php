<?php

namespace App\Http\Controllers\Chats;

use App\Models\Chats;
use App\Http\Controllers\Controller;
use App\Models\MensajesChat;
use App\Models\MensajesNuevos;
use App\Models\User;
use App\Models\UsuariosChat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\PushNotifications;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Api\NotificationsNuevasController;
use Carbon\Carbon;
use App\Models\MensajesPNChat;
use App\Models\MensajesPGChat;
use App\Http\Controllers\TranslationsController; 
use App\Http\Controllers\BadWordsController;
use App\Jobs\SendDeleteChatMessageNotificationJob;
use App\Jobs\SendChatNotificationJob;

class MensajesChatController extends Controller
{


    public function deleteChatMessage(Request $request)
{
    Log::info("SE LLAMA AL deleteChatMessage");

    $chatMessId = $request->messageId;
    Log::info($chatMessId);

    $chatId = MensajesChat::where('id', $chatMessId)->value('chat_id');

    try {
        DB::beginTransaction();
        DB::table('mensajes_nuevos')->where('mensaje_id', $chatMessId)->delete();
        DB::table('mensajes_chat')->where('id', $chatMessId)->delete();
        DB::commit();
        $userIds = DB::table('usuarios_chats')
            ->where('chat_id', $chatId)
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
                    'tipoNotificacion' => 'ChatMessDeleteNotificacion',
                ]
            ];

            /*foreach ($tokens as $token) {
                $usuarioDestinatarioId = $token->id_usuario;
                app(NotificationsNuevasController::class)->sendDeleteChatMessageNotifications(
                    $usuarioDestinatarioId,
                    $chatId,
                    $chatMessId,
                    'ChatMessDeleteNotificacion'
                );
            }*/
            foreach ($tokens as $token) {
                $usuarioDestinatarioId = $token->id_usuario;

                SendDeleteChatMessageNotificationJob::dispatch(
                    $usuarioDestinatarioId,
                    $chatId,
                    $chatMessId,
                    'ChatMessDeleteNotificacion'
                )->onQueue('notifications');
            }
        }

        return response()->json(['success' => 'Mensaje de Chat eliminado correctamente'], 200);

    } catch (\Exception $e) {
        DB::rollBack();

        return response()->json([
            'error' => 'Error al eliminar el mensaje de chat',
            'message' => $e->getMessage()
        ], 500);
    }
}


    


    public function index($chat_id){
        $mensajes =  MensajesChat::where('chat_id', $chat_id)->get();
        $user_id = \Auth::id();

        foreach($mensajes as $mensaje) {
            Log::info($mensajes->id);
            if($mensaje->user_id != $user_id) {
                $user=User::where('id', $mensaje->user_id)->first();
                $mensaje->avatar = $user->avatar;

            }
            if($mensaje->imagen){
                //$mensaje->imagen= "data:image/jpeg;base64,".base64_encode(Storage::disk('local')->get($mensaje->imagen));
            }
        }

        return response() -> json($mensajes, 200, ['Content-type'=> 'application/json; charset=utf-8'], JSON_UNESCAPED_UNICODE);
    }

    public function store($chat_id,Request $mensaje){
        return $this->addMensaje($chat_id,$mensaje);
    }

    public function show($chat_id, $id){
        return MensajesChat::where('chat_id', $chat_id)->where('id', $id)->get();
    }

    public function update(Request $request, MensajesChat $mensaje){
        $mensaje->fill($request->all())->save();
        return $mensaje;
    }

    public function destroy($id,MensajesChat $mensaje){
        $mensaje->delete();
        return response()->json(['mensaje'=>'Borrado correctamente']);
    }

    public function addMensaje($chat_id,Request $request) {
        
        $usuarioDestinatario=null;
        Log::info('----------------------------------');
        Log::info('addMensaje');
        Log::info($request);
        //traducir 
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
                $mensaje = MensajesChat::create([
                    'texto' => $request->texto,
                    'user_id' => \Auth::id(),
                    'chat_id' => $chat_id,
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


                //---


                $chat = Chats::where('id', $chat_id)->first();
        
                    

                    $user=User::where('id', $mensaje->user_id)->first();
                    $mensaje->avatar = $user->avatar;
                    $mensaje->user_name = $user->name;


                    Log::info("antes de datos");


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
                    
                    

                    Log::info("DESPUES");

                    $users =  UsuariosChat::where('chat_id', $chat_id)->get();

                    foreach($users as $user) {
                        if($user->user_id != \Auth::id()) {
                            MensajesNuevos::create([
                                'user_id' => $user->user_id,
                                'chat_id' => $chat_id,
                                'mensaje_id' => $mensaje->id
                            ]);
                        }
                    }

                    $current_date_time = Carbon::now()->toDateTimeString(); // Produces something like "2019-03-11 12:25:00
                    $chat->updated_at=$current_date_time;
                    $chat->save();

                    $usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_chats where chat_id='.$chat_id.') AND id_usuario !='.\Auth::id());
                    
                    Log::info("APUNTO DE ENVIAR NOTIFICACIONES");
                    
                    if(collect($usuarios)->isNotEmpty()){


                        $usuarioDestinatario=User::where('id',$usuarios[0]->id_usuario)->first();
                        $translation = $translationsController->traduccionSimple('Envió un mensaje de audio',$request->language_code,$usuarioDestinatario->languaje);


                        // Flatten $data into a string representation (e.g., json_encode it)
                        $flattened_message = json_encode($data);

                        $msg_payload = array(
                            'mtitle' => $mensaje->user_name,
                            'mdesc' => $translation,
                            'data' => [
                                'id'=>$chat_id,
                                'nombre'=>$chat->nombre,
                                'mensaje' => $flattened_message,
                                'tipoNotificacion'=>'ChatNotificacion',
                                'avatar'=>$mensaje->avatar,
                            ]
                        );


                        Log::info($msg_payload);


                        
                        //$nc=new NotificationsNuevasController();
                        //$nc->sendChatNotification2($usuarios[0]->id_usuario, $msg_payload,$request->idDevice);
                        SendChatNotificationJob::dispatch($usuarios[0]->id_usuario, $msg_payload, $request->idDevice)->onQueue('notifications');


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











                //---
    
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


            $originalName = $request->pdfData[0];
            $path = $request->archive;
            //$path = 'user-post-chats/' . date('mdYHis') . uniqid() . '.pdf';

            //YA NO ES NECESARIO PORQUEYA LO HEOS GUARDADO
            //Storage::disk('public')->put($path, file_get_contents($archive));


            Log::info('NOMBRE:');
            Log::info($request->pdfData[0]);
            $tam=$request->pdfData[1];
            Log::info('-------');
           
         
            $mensaje = MensajesChat::create([
                'texto' => $request->texto,
                'user_id' => \Auth::id(),
                'chat_id' => $chat_id,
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


            



            //------------------------------------------------
            $chat = Chats::where('id', $chat_id)->first();
        
                    
                    $user=User::where('id', $mensaje->user_id)->first();
                    $mensaje->avatar = $user->avatar;
                    $mensaje->user_name = $user->name;
                    Log::info("antes de datos");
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
                    $users =  UsuariosChat::where('chat_id', $chat_id)->get();
                    foreach($users as $user) {
                        if($user->user_id != \Auth::id()) {
                            MensajesNuevos::create([
                                'user_id' => $user->user_id,
                                'chat_id' => $chat_id,
                                'mensaje_id' => $mensaje->id
                            ]);
                        }
                    }
                    $current_date_time = Carbon::now()->toDateTimeString(); // Produces something like "2019-03-11 12:25:00
                    $chat->updated_at=$current_date_time;
                    $chat->save();
                    $usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_chats where chat_id='.$chat_id.') AND id_usuario !='.\Auth::id());
                    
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
                                'tipoNotificacion'=>'ChatNotificacion',
                                'avatar'=>$mensaje->avatar,
                            ]
                        );
                        Log::info($msg_payload);

                        //$nc=new NotificationsNuevasController();
                        
                        //$nc->sendChatNotification2($usuarios[0]->id_usuario, $msg_payload,$request->idDevice);
                        SendChatNotificationJob::dispatch($usuarios[0]->id_usuario, $msg_payload, $request->idDevice)->onQueue('notifications');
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
            //----------------------------------------------------

















            //----------------------------------------------------
           
        }
        else if($request->filled('imagen')){
            $img=$request->imagen;
            $img = str_replace('data:image/jpeg;base64,', '', $img);
            $img = str_replace(' ', '+', $img);
            $img=base64_decode($img);
            $imageName =date('mdYHis') . uniqid() .'.jpeg';
            //Storage::disk('local')->put('chats/'.$imageName, $img);
            Storage::disk('public')->put('user-post-chats/' . $imageName, $img);
            $path="user-post-chats/".$imageName;
            //$path="chats/".$imageName;
            //Log::info($path);
            $mensaje = MensajesChat::create([
                'texto' => $request->texto,
                'user_id' => \Auth::id(),
                'chat_id' => $chat_id,
                'imagen'=>$path,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            
            //obtener url completa
            if($mensaje->imagen){
                $mensaje->imagen=url('storage/' . $mensaje->imagen);
               // $mensaje->imagen= "data:image/jpeg;base64,".base64_encode(Storage::disk('local')->get($mensaje->imagen));
            }


        $user=User::where('id', $mensaje->user_id)->first();
        $mensaje->avatar = $user->avatar;
        $mensaje->user_name = $user->name;

        if($mensaje) {

            $response=$mensaje;

            $chat = Chats::where('id', $chat_id)->first();
            

            $users =  UsuariosChat::where('chat_id', $chat_id)->get();

            foreach($users as $user) {
                if($user->user_id != \Auth::id()) {
                    MensajesNuevos::create([
                        'user_id' => $user->user_id,
                        'chat_id' => $chat_id,
                        'mensaje_id' => $mensaje->id
                    ]);
                }
            }

            $current_date_time = Carbon::now()->toDateTimeString(); // Produces something like "2019-03-11 12:25:00
            $chat->updated_at=$current_date_time;
            $chat->save();

            $usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_chats where chat_id='.$chat_id.') AND id_usuario !='.\Auth::id());
            if(collect($usuarios)->isNotEmpty()){
                //$response = PushNotifications::sendNotifications($usuarios, $msg_payload);
                $nc=new NotificationsNuevasController();
                /*----------*///$theUsuario=UsuariosChat::where('chat_id', $chat_id)->where('user_id','!=',\Auth::id())->first();
                //Log::info($usuarios[0]->id_usuario);
                //$nc->sendChatNotification($usuarios[0]->id_usuario,'Nuevo mensaje','Nuevo mensaje');

                $usuarioDestinatario=User::where('id',$usuarios[0]->id_usuario)->first();
                $translation = $translationsController->traduccionSimple('Envió una imagen',$request->language_code,$usuarioDestinatario->languaje);

                $msg_payload = array(
                    'mtitle' => $mensaje->user_name,
                    'mdesc' => $translation,
                    'data' => [
                        'id'=>$chat_id,
                        'nombre'=>$chat->nombre,
                        'mensaje' => $mensaje,
                        'tipoNotificacion'=>'ChatNotificacion',
                        'avatar'=>$mensaje->avatar,
                    ]
                );

               // $nc->sendChatNotification2($usuarios[0]->id_usuario, $msg_payload,$request->idDevice);
                SendChatNotificationJob::dispatch($usuarios[0]->id_usuario, $msg_payload, $request->idDevice)->onQueue('notifications');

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



        }else{


            $badWordsController = new BadWordsController();
            $hasBadWords = $badWordsController->badWordsCoincidences($request->texto);

            if($hasBadWords){
                return response()->json([
                    'response' => 'No se ha podido añadir el mensaje debido a quew se detectaron palabras malsonantes, mal hablado'
                ],400);
            }

            $mensaje = MensajesChat::create([
                'texto' => $request->texto,
                'user_id' => \Auth::id(),
                'chat_id' => $chat_id,
                'created_at' => now(),
                'updated_at' => now()
            ]);



            
            $mensaje->save();
            //$translations = $translationsController->createMessage($mensaje,$request->language_code);
           
            $response = $mensaje;


        }


        $user=User::where('id', $mensaje->user_id)->first();
        $mensaje->avatar = $user->avatar;
        $mensaje->user_name = $user->name;
        

        if($mensaje) {

            Log::info("LLEGO AQUI 1");

            $chat = Chats::where('id', $chat_id)->first();

            

            $users =  UsuariosChat::where('chat_id', $chat_id)->get();

            foreach($users as $user) {
                if($user->user_id != \Auth::id()) {
                    MensajesNuevos::create([
                        'user_id' => $user->user_id,
                        'chat_id' => $chat_id,
                        'mensaje_id' => $mensaje->id
                    ]);
                }
            }

            $current_date_time = Carbon::now()->toDateTimeString(); // Produces something like "2019-03-11 12:25:00
            $chat->updated_at=$current_date_time;
            $chat->save();

            $usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_chats where chat_id='.$chat_id.') AND id_usuario !='.\Auth::id());
            if(collect($usuarios)->isNotEmpty()){


                Log::info("LLEGO AQUI 2");
                $usuarioDestinatario=User::where('id',$usuarios[0]->id_usuario)->first();
            
                //$translation = $translationsController->traduccionSimple($request->texto,$request->language_code,$usuarioDestinatario->languaje);
               // Log::info($translation);
                $msg_payload = array(
                    'mtitle' => $mensaje->user_name,
                    'mdesc' => $request->texto,
                    'data' => [
                        'id'=>$chat_id,
                        'nombre'=>$chat->nombre,
                        'mensaje' => $mensaje,
                        'tipoNotificacion'=>'ChatNotificacion',
                        'avatar'=>$mensaje->avatar,
                    ]
                );

                //$response = PushNotifications::sendNotifications($usuarios, $msg_payload);
                $nc=new NotificationsNuevasController();
                /*----------*///$theUsuario=UsuariosChat::where('chat_id', $chat_id)->where('user_id','!=',\Auth::id())->first();
                //Log::info($usuarios[0]->id_usuario);
                //$nc->sendChatNotification($usuarios[0]->id_usuario,'Nuevo mensaje','Nuevo mensaje');

                try {
                    Log::info("ANTES DE sendChatNotification2");
                    // Intentar enviar la notificación
                    //$nc->sendChatNotification2($usuarios[0]->id_usuario, $msg_payload,$request->idDevice);
                    SendChatNotificationJob::dispatch($usuarios[0]->id_usuario, $msg_payload, $request->idDevice)->onQueue('notifications');
                } catch (Exception $e) {
                    // Capturar y registrar el error en el log
                    Log::info("⚠️ Error al enviar la notificación: " . $e->getMessage());
                }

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






    public function getComentarios(Request $request){


        /*
        
        $mensajes =  MensajesChat::where('chat_id', $request->chatId)->get();
        $user_id = \Auth::id();

        foreach($mensajes as $mensaje) {
            if($mensaje->user_id != $user_id) {
                $user=User::where('id', $mensaje->user_id)->first();
                $mensaje->avatar = $user->avatar;

            }
            if($mensaje->imagen){
                $mensaje->imagen= "data:image/jpeg;base64,".base64_encode(Storage::disk('local')->get($mensaje->imagen));
            }
        }

        return response() -> json($mensajes, 200, ['Content-type'=> 'application/json; charset=utf-8'], JSON_UNESCAPED_UNICODE);
    }
        */


        Log::info($request->all());
       
       



        $mensajes=[];
        $mensajes = MensajesChat::query();

        // Obtener el ID del chat y el usuario actual
        $chatId = $request->chatId;
        $userId = \Auth::id();

        // Filtrar por el chat_id
        $mensajes = $mensajes->where('chat_id', $chatId);

        // Si se envía el ID del último mensaje cargado (al hacer scroll), cargar los anteriores
        if ($request->has('lastMessageId') && !is_null($request->lastMessageId)) {
            $lastMessageId = $request->lastMessageId;

            // Cargar los mensajes anteriores al último mensaje que ya se ha mostrado
            $mensajes = $mensajes->where('id', '<', $lastMessageId);
        }

       
        // Ordenar por ID descendente para obtener los últimos mensajes y limitar a 10
        $mensajes = $mensajes->orderBy('id', 'desc')->limit(10)->get();

        // Invertir el orden para que se muestren correctamente en el frontend
        Log::info('antes');
        Log::info($mensajes);
        $mensajes = $mensajes->reverse();
        Log::info('depues');
        Log::info($mensajes);

        // Obtener el último ID de mensaje (el más antiguo de esta tanda)
        $ultimoMensajeId = $mensajes->isNotEmpty() ? $mensajes->first()->id : -1; // Null si no hay más mensajes

        $translationsController = new TranslationsController();
        foreach($mensajes as $mensaje) {
            if($mensaje->user_id != $userId) {
                $user=User::where('id', $mensaje->user_id)->first();
                $mensaje->avatar = $user->avatar;

               /* if($request->language_code!='en' && $mensaje->texto!=null){
                    
        
                    $translation = $translationsController->obtainTranslateChat($mensaje, $request->language_code);
        
                    if (!empty($translation)) {
                        $mensaje->texto = $translation['texto'];
                    }
                }*/


            }
            if($mensaje->imagen){
                $mensaje->imagen=url('storage/' . $mensaje->imagen);
               // $mensaje->imagen= "data:image/jpeg;base64,".base64_encode(Storage::disk('local')->get($mensaje->imagen));
            }
        }



        $resultado = array(
            'messages' => $mensajes,
            'ultimoMensajeId' => $ultimoMensajeId,
        );

        //return $resultado;

        return response() -> json($resultado, 200, ['Content-type'=> 'application/json; charset=utf-8'], JSON_UNESCAPED_UNICODE);
    }







    public function getPNComentarios(Request $request){

        Log::info($request->all());

        Log::info('getPNComentarios');

        $mensajes=[];
        $mensajes = MensajesPNChat::query();

        // Obtener el ID del chat y el usuario actual
        $chatId = $request->chatId;
        $userId = \Auth::id();

        // Filtrar por el chat_id
        $mensajes = $mensajes->where('pn_chat_id', $chatId);

        // Si se envía el ID del último mensaje cargado (al hacer scroll), cargar los anteriores
        if ($request->has('lastMessageId') && !is_null($request->lastMessageId)) {
            $lastMessageId = $request->lastMessageId;

            // Cargar los mensajes anteriores al último mensaje que ya se ha mostrado
            $mensajes = $mensajes->where('id', '<', $lastMessageId);
        }

       
        // Ordenar por ID descendente para obtener los últimos mensajes y limitar a 10
        $mensajes = $mensajes->orderBy('id', 'desc')->limit(10)->get();

        // Invertir el orden para que se muestren correctamente en el frontend
        Log::info('antes');
        Log::info($mensajes);
        $mensajes = $mensajes->reverse();
        Log::info('depues');
        Log::info($mensajes);

        // Obtener el último ID de mensaje (el más antiguo de esta tanda)
        $ultimoMensajeId = $mensajes->isNotEmpty() ? $mensajes->first()->id : -1; // Null si no hay más mensajes

        $translationsController = new TranslationsController();

        foreach($mensajes as $mensaje) {

            if($request->language_code!='en' && $mensaje->texto!=null){
                    
        
                /*$translation = $translationsController->obtainTranslatePnChat($mensaje, $request->language_code);
                Log::info('traduccion devuelta');
                Log::info($translation);
                if (!empty($translation)) {
                    $mensaje->texto = $translation['texto'];
                }*/
            }

            if($mensaje->user_id != $userId) {
                $user=User::where('id', $mensaje->user_id)->first();
                $mensaje->avatar = $user->avatar;

                

            }
            if($mensaje->imagen){
                $mensaje->imagen=url('storage/' . $mensaje->imagen);
            }
        }



        $resultado = array(
            'messages' => $mensajes,
            'ultimoMensajeId' => $ultimoMensajeId,
        );

        //return $resultado;

        return response() -> json($resultado, 200, ['Content-type'=> 'application/json; charset=utf-8'], JSON_UNESCAPED_UNICODE);
    }


    public function getPGComentarios(Request $request){

        Log::info($request->all());

        $mensajes=[];
        $mensajes = MensajesPGChat::query();

        // Obtener el ID del chat y el usuario actual
        $chatId = $request->chatId;
        $userId = \Auth::id();

        // Filtrar por el chat_id
        $mensajes = $mensajes->where('pg_chat_id', $chatId);

        // Si se envía el ID del último mensaje cargado (al hacer scroll), cargar los anteriores
        if ($request->has('lastMessageId') && !is_null($request->lastMessageId)) {
            $lastMessageId = $request->lastMessageId;

            // Cargar los mensajes anteriores al último mensaje que ya se ha mostrado
            $mensajes = $mensajes->where('id', '<', $lastMessageId);
        }

       
        // Ordenar por ID descendente para obtener los últimos mensajes y limitar a 10
        $mensajes = $mensajes->orderBy('id', 'desc')->limit(10)->get();

        // Invertir el orden para que se muestren correctamente en el frontend
        Log::info('antes');
        Log::info($mensajes);
        $mensajes = $mensajes->reverse();
        Log::info('depues');
        Log::info($mensajes);

        // Obtener el último ID de mensaje (el más antiguo de esta tanda)
        $ultimoMensajeId = $mensajes->isNotEmpty() ? $mensajes->first()->id : -1; // Null si no hay más mensajes


        $translationsController = new TranslationsController();

        foreach($mensajes as $mensaje) {



            /*if($request->language_code!='en' && $mensaje->texto!=null){
                    
        
                $translation = $translationsController->obtainTranslatePgChat($mensaje, $request->language_code);
                Log::info('traduccion devuelta');
                Log::info($translation);
                if (!empty($translation)) {
                    $mensaje->texto = $translation['texto'];
                }
            }*/

            if($mensaje->user_id != $userId) {
                $user=User::where('id', $mensaje->user_id)->first();
                $mensaje->avatar = $user->avatar;

            }
            if($mensaje->imagen){
                $mensaje->imagen=url('storage/' . $mensaje->imagen);
                //$mensaje->imagen= "data:image/jpeg;base64,".base64_encode(Storage::disk('local')->get($mensaje->imagen));
            }
        }



        $resultado = array(
            'messages' => $mensajes,
            'ultimoMensajeId' => $ultimoMensajeId,
        );

        //return $resultado;

        return response() -> json($resultado, 200, ['Content-type'=> 'application/json; charset=utf-8'], JSON_UNESCAPED_UNICODE);
    }












    public function obtainAudioMenssage(Request $request){


        $mensaje=MensajesChat::where('id',$request->id)->first();

        return $mensaje;
       // Log::info($request->all());


/*
        Log::info($request->audioURL);
        //https://in-situ360.com/devxerintel/storage/user-post-chats/1002202408291766fce83de64cb.mp3

        $filePath = substr($request->audioURL, strpos($request->audioURL, 'storage/'));

        
        // Verificar que el archivo esté en la ruta correcta
        $storagePath = str_replace('storage/', '', $filePath); // Quitar 'storage/' si está presente
        $fullPath = storage_path('app/public/' . $storagePath); // Obtener la ruta completa del archivo

        Log::info("Ruta completa del archivo: " . $fullPath);

        // Verificar que el archivo exista
        if (file_exists($fullPath)) {
            $fileContent = file_get_contents($fullPath);

            // Comprobar que el archivo es un MP3
            $mimeType = mime_content_type($fullPath);
            if ($mimeType === 'audio/x-hx-aac-adts'|| $mimeType === 'audio/mpeg' || $mimeType === 'audio/mp3') {
                // Codificar en base64
                $base64 = base64_encode($fileContent);
                // Devolver el Base64 en un JSON
                return response()->json(['base64' => $base64]);
            } else {
                return response()->json(['error' => 'Invalid file type'], 400);
            }
        } else {
            return response()->json(['error' => 'File not found'], 404);
        }
*/

    }



    public function obtainMessage(Request $request){


        $mensaje=MensajesChat::where('id',$request->id)->first();

        return $mensaje;
    
    }

    public function obtainPNMessage(Request $request){


        $mensaje=MensajesPNChat::where('id',$request->id)->first();

        return $mensaje;
    
    }


    public function obtainPGMessage(Request $request){


        $mensaje=MensajesPGChat::where('id',$request->id)->first();

        return $mensaje;
    
    }



    public function deleteChat(Request $request){

        $chatId = $request->chatId;

        if (!$chatId) {
            return response()->json(['error' => 'Chat ID is required'], 400);
        }

        try {
            // Iniciar transacción para evitar inconsistencias
            DB::beginTransaction();

            // Eliminar mensajes nuevos relacionados con el chat
            DB::table('mensajes_nuevos')->where('chat_id', $chatId)->delete();

            // Eliminar mensajes del chat relacionados
            DB::table('mensajes_chat')->where('chat_id', $chatId)->delete();

            // Eliminar registros de usuarios en ese chat
            DB::table('usuarios_chats')->where('chat_id', $chatId)->delete();

            // Finalmente, eliminar el chat en sí mismo
            DB::table('chats')->where('id', $chatId)->delete();

            // Confirmar la transacción
            DB::commit();

            return response()->json(['success' => 'Chat eliminado correctamente'], 200);
        } catch (\Exception $e) {
            // Si hay algún error, deshacer la transacción
            DB::rollBack();

            return response()->json(['error' => 'Error al eliminar el chat', 'message' => $e->getMessage()], 500);
        }
    }




    


}

