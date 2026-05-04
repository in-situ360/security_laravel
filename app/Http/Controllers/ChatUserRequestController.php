<?php

namespace App\Http\Controllers;
use App\Models\User;
use App\Models\ChatUserRequest;
use App\Models\Chats;
use App\Models\UsuariosChat;
use App\Models\FollowedUser;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Http\Controllers\Api\NotificationsNuevasController;
use App\Models\Notification;
use App\Models\BlockedUser;
use App\Jobs\TranslateChatUserRequestJob;
use App\Jobs\SendChatRequestNotificationJob;
use App\Jobs\SendChatAcceptedNotificationJob;
use App\Models\MensajesChat;


class ChatUserRequestController extends Controller
{


    public function sendRequest(Request $request)
    {
       // Log::info("entro sendRequest");
       // Log::info($request->all());

        $theRequest=ChatUserRequest::where('user_id',Auth::id())->where('user_requested_id',$request->userId)->first();

        if($theRequest!=null){
            $resultado = array(
                'state' => 'COINCIDENCE',
            );
            return $resultado;

        }
        else{

            $nuevo = ChatUserRequest::create([
                "user_id" => Auth::id(),
                "user_requested_id" => $request->userId,
                "message" =>$request->message,
                
            ]);

            $nuevo->save();

            if($request->language_code!='en'){
                $translationsController = new TranslationsController();
                $translation = $translationsController->createChatUserRequestInstant($nuevo,$request->language_code);
                //$translation = $translationsController->createChatUserRequest($nuevo,$request->language_code);
                TranslateChatUserRequestJob::dispatch($nuevo, $request->language_code)->onQueue('translations');
            }
            
            
         

            $user=User::where('id', Auth::id())->first();
            $otroUsuario=User::where('id', $request->userId)->first();
            $prefijoLenguaje='en';
            if($otroUsuario!=null){
                $prefijoLenguaje= $otroUsuario->languaje;
            }
       
        

//
       /*  $nuevaNotificacion=Notification::create([
            "title" => 'Nueva Solicitud de chat',
            "user_id"=>$request->userId,
            "description" => $user->name.' ha solicitado chatear contigo',
            "data" => json_encode([
                [
                "id" => (string) $nuevo->id,
                "tipoNotificacion" => 'ChatNewRequestNotificacion',
                ]
            ])
        ]);

        $nuevaNotificacion->save();

      

        $translationsController = new TranslationsController();
        $translation = $translationsController->createNotification($nuevaNotificacion,$request->language_code,$prefijoLenguaje);
          
       

        $msg_payload = array(
            'mtitle' => $translation['title'],
            'mdesc' => $translation['description'],
            'data' => [
                'id' => (string) $nuevo->id,
                'tipoNotificacion' => 'ChatNewRequestNotificacion',
            ]
        );



        $usuarios = DB::table('app_tokens')
        ->where('id_usuario', '=', $request->userId)
        ->get();
        
        if(collect($usuarios)->isNotEmpty()){   
            
            
            $nc=new NotificationsNuevasController();
            $nc->sendNewChatRequesNotification($usuarios[0]->id_usuario,$msg_payload,$request->userId);           
        } 
        else {
           Log::info('No hay tokens');    
        }
        */



        SendChatRequestNotificationJob::dispatch(
            Auth::id(),                  // senderId
            $request->userId,            // receiverId
            $nuevo,                  // chatRequest
            $request->language_code,     // languageCode
            $prefijoLenguaje             // prefijoLenguaje (idioma del receptor)
        )->onQueue('notifications');


            $resultado = array(
                'state' => 'CREATED',
            );
            return $resultado;
        }
    }


    public function controlRequest(Request $request)
    {//  protected $fillable=["user_id","user_requested_id","message"];

        Log::info("entro controlRequest");

        Log::info($request->all());

        $theRequest=ChatUserRequest::where('user_id',Auth::id())->where('user_requested_id',$request->userId)->first();

        Log::info('1');
        if($theRequest!=null){
            $resultado = array(
                'state' => 'DONTACCESS',
            );

            Log::info('5');
            return $resultado;

        }
        else{

            $resultado = array(
                'state' => 'ACCESS',
            );


            
            //  Obtener chat_id para $user1
            $user1ChatIds = DB::table('usuarios_chats')
            ->where('user_id', Auth::id())
            ->pluck('chat_id');

            //  Obtener chat_id para $user2
            $user2ChatIds = DB::table('usuarios_chats')
            ->where('user_id', $request->userId)
            ->pluck('chat_id');

            // Obtener los chat_id que coincidan en ambos arrays
            $commonChatIds = $user1ChatIds->intersect($user2ChatIds);

            // Convertir a array si es necesario
            $commonChatIdsArray = $commonChatIds->toArray();


            //obtengo el chat
            $chat=Chats::whereIn('id',$commonChatIdsArray)->first();



            if($chat!=null){
                $resultado = array(
                    'state' => 'GOCHAT',
                    'chat' =>$chat,
                );

            }
            

            
            Log::info('4');
            return $resultado;

        }

    }


    public function obtainUserRequests(Request $request){

        Log::info('llego a obtainUserRequests');
        Log::info($request);
        Log::info('llego a obtainUserRequests');
        //usuario que he bloqueado
        $blockedUsersIds=BlockedUser::where('user_id',Auth::id())->pluck('user_blocked_id');
        //usuarios que me han bloqueado
        $otherBlockedUsersIds=BlockedUser::where('user_blocked_id',Auth::id())->pluck('user_id');
        $theRequest=ChatUserRequest::where('user_requested_id',Auth::id())->orWhere('user_id',Auth::id())->whereNotIn('user_id',$blockedUsersIds)->whereNotIn('user_id',$otherBlockedUsersIds)->orderBy('created_at','asc')->get();


        if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            Log::info("ENTRO EN TRADUCCION DE CHAT REQUEST");
           
            foreach ($theRequest as $tr) {
                $translation = $translationsController->obtainTranslateChatUserRequest($tr, $request->language_code);
                if (!empty($translation)) {

                    Log::info("TRADUCCION RECIBIDA: ");
                    // Asignar la traducción de nombre si existe
                    $tr->message = $translation['message'];
                    Log::info("TRADUCCION FINAL: ".$tr);
                }
            }
            
        }

       

        Log::info($theRequest);
        Log::info('fin $theRequest');
        return $theRequest;


    }

    public function deleteUserRequests(Request $request){

        $theRequest=ChatUserRequest::where('id',$request->id)->first();
        $theRequest->delete();

        $resultado = array(
            'state' => 'REQUEST-DELETED',
        );

        return $resultado;


    }


    public function acceptUserRequests(Request $request){

        $theRequest=ChatUserRequest::where('id',$request->id)->first();

        $notUserId=$theRequest->user_id;
        Log::info("1");
        Log::info($notUserId);
        if($theRequest!=null){
       
        
        //CREO EL CHAT Y LUEGO LOS USERCHATS PARA CADA UNO DE LOS USUARIOS 
        
        
        $thechat=Chats::create([
            "nombre"=>'chat-'.$theRequest->user_id.'-'.$theRequest->user_requested_id,

        ]);
        $thechat->save();
        Log::info($thechat);

        $uschat=UsuariosChat::create([
            "user_id"=>$theRequest->user_id,
            "chat_id"=>$thechat->id,
        ]);
        $uschat->save();

        $uschat=UsuariosChat::create([
            "user_id"=>$theRequest->user_requested_id,
            "chat_id"=>$thechat->id,
        ]);
        $uschat->save();

        $msg = MensajesChat::create([
            'chat_id' => $thechat->id,
            'user_id' => $theRequest->user_id,
            'texto' => $theRequest->message,
        ]);
        
        
        //por si el otro tambien tenia una solicitud
        $otherRequest=ChatUserRequest::where('user_requested_id',$theRequest->user_id)->where('user_id',$theRequest->user_requested_id)->first();

        if($otherRequest!=null){
            $otherRequest->delete();
        }
        
        
        $theRequest->delete();

//aki
        $user=User::where('id', Auth::id())->first();
       

        $mensajeData = [
            'texto' => '',
            'avatar' => $user->avatar,
            'user_name' => $user->name,
            'user_id' => \Auth::id(),
            'chat_id' => $thechat->id,
            'created_at' => now(),
            'updated_at' => now()
        ];
        
        


       
        //$usuarios = DB::select('select * from app_tokens where id_usuario in (select user_id from usuarios_chats where chat_id='.$thechat->id.') AND id_usuario !='.\Auth::id());
       
        $nuevaNotificacion=Notification::create([
            "title" => 'You have a new chat',
            "user_id"=>$theRequest->user_id,
            "description" => 'A new chat has been created with '.$user->name,
            "data" => json_encode([
                [
                "id" => (string) $thechat->id,
                "otherUserId"=>(string) Auth::id(),
                "tipoNotificacion" => 'ChatAcceptedNotificacion',
                ]
            ])
        ]);

/*
        //TRADUCCION ---------------------------------------------
        $prefijoLenguaje=User::where('id',$theRequest->user_requested_id)->first();
        $translationsController = new TranslationsController();
        $translation = $translationsController->createNotification($nuevaNotificacion,'en',$prefijoLenguaje->languaje);
          
        

        $msg_payload = array(
            'mtitle' => $translation['title'],//$user->name,//ESTO ESTABA ANTES DE LA TRADUCCION
            'mdesc' => $translation['description'],
            'data' => [
                'id' => (string) $thechat->id,
                'nombre' => $thechat->nombre,
                'mensaje_texto' => $mensajeData['texto'],
                'mensaje_avatar' => $mensajeData['avatar'],
                'mensaje_user_name' => $mensajeData['user_name'],
                'mensaje_user_id' => (string) $mensajeData['user_id'],
                'mensaje_chat_id' => (string) $mensajeData['chat_id'],
                'mensaje_created_at' => $mensajeData['created_at']->toDateTimeString(),
                'mensaje_updated_at' => $mensajeData['updated_at']->toDateTimeString(),
                'tipoNotificacion' => 'ChatAcceptedNotificacion',
                'avatar' => $user->avatar,
            ]
        );


       
        $usuarios = DB::table('app_tokens')
        ->where('id_usuario', '=', $notUserId)
        ->get();
        
        if(collect($usuarios)->isNotEmpty()){
            Log::info("2");
            Log::info($notUserId);
            $nc=new NotificationsNuevasController();
            $nc->sendChatRequestedAcceptedNotification($usuarios[0]->id_usuario,$msg_payload,$notUserId);

            $response ='hola';
           // return response()->json([
             //   'response' => $response,
             // 'users'=>$usuarios
            //]);
        } 
        else {
           // return response()->json([
             //   'response' => 'No hay tokens'
           // ]);
        }*/

        // SendChatAcceptedNotification(
        //     $nuevaNotificacion,
        //     $thechat,
        //     $mensajeData,
        //     $notUserId,
        //     $user->avatar
        // )->onQueue('notifications');

        $resultado = array(
            'state' => 'REQUEST-ACCEPTED',
            'newChat'=>$thechat,
        );

        }
        else{
            $resultado = array(
                'state' => 'REQUEST-NOT-EXIST',
            );

        }

        return $resultado;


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
}
