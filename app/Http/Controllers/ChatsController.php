<?php

namespace App\Http\Controllers;

use App\Models\Chats;
use App\Models\MensajesChat;
use App\Models\User;
use App\Models\MensajesNuevos;
use App\Models\UsuariosChat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\TranslationsController; 
use App\Models\BlockedUser;
use App\Models\ChatUserRequest;


class ChatsController extends Controller
{

    public function actu(){
        $current_date_time = Carbon::now()->toDateTimeString(); // Produces something like "2019-03-11 12:25:00"
       // $current_timestamp = Carbon::now()->timestamp;// Produces something like 1552296328
        $chat = Chats::where('id','1')->first();
        $chat->updated_at=$current_date_time;
        $chat->save();
        return $chat;
    }

    public function index(){
        //Log::info('llega al index:');


       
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
        $distinctChatIds = UsuariosChat::whereIn('user_id', $combinedBlockedIds)
        ->distinct()
        ->pluck('chat_id');

        

        $chatIds=UsuariosChat::where('user_id',Auth::id())->distinct()->pluck('chat_id')->toArray();
        $chats = Chats::whereIn('id',$chatIds)->whereNotIn('id',$distinctChatIds)->orderBy('updated_at', 'desc')->get();
            foreach($chats as $chat){

                $hora = MensajesChat::where('chat_id', $chat->id)->orderBy('created_at', 'desc')->first();


                $usuarioActual=User::where('id',Auth::id())->first();

                $translationsController = new TranslationsController();
                /*if($hora!=null && $usuarioActual->languaje!='en' && $hora->texto!=null){
        
        
                    Log::info('ANTES traduccion ');
                    Log::info('HOLRA:  ');
                    Log::info($hora);
                    Log::info(Auth::id());
                    $usuarioActual=User::where('id',Auth::id())->first();
                    Log::info($usuarioActual);
                    Log::info('>>>>>>>>>>>>>>>>>>>:  ');
        
                        $translation = $translationsController->obtainTranslateChat($hora, $usuarioActual->languaje);
                        Log::info('traduccion devuelta');
                        Log::info($translation);
                        if (!empty($translation)) {
                            $hora->texto = $translation['texto'];
                        }
                    }*/

                $chat->mensajes_nuevos=MensajesNuevos::where('user_id',Auth::id())->where('chat_id',$chat->id)->count();
                $chat->ultimo_mensaje = $hora;
                $chat->otherUser=UsuariosChat::where('chat_id',$chat->id)->where('user_id','!=',Auth::id())->first();
            }


           // Log::info($chats);

        return $chats;
    }

    public function store(Request $request){
        $corral=Chats::create($request->all());

        $usuarioChat = UsuariosChat::create([
            'corral_id' => $corral->id,
            'user_id' => \Auth::id()
        ]);

        if($usuarioChat) {
            return response()->json([
                'message' => 'Successfully join chat!'], 201);
        } else {
            return response()->json([
                'message' => 'Error join corral!'], 500);
        }
    }

    public function show($id){
        return Chats::where('id', $id)->get();
    }

    public function update(Request $request, Chats $chat){
        $chat->fill($request->all())->save();
        return $chat;
    }

    public function destroy($id,Chats $chat){
        $chat->delete();
        return response()->json(['corral'=>'Borrado correctamente']);
    }


    public function goCreateChat($seller_id){


        //Log::info(Auth::id());
       // Log::info($seller_id);



        
        $userschat1=UsuariosChat::where('user_id',$seller_id)->distinct()->pluck('chat_id')->toArray();
        $userschat2=UsuariosChat::where('user_id',Auth::id())->whereIn('chat_id',$userschat1)->first();


        //Log::info($userschat2);

        if($userschat2==null){//si es nulo esque no hay ningun chat entre estos dos usuario (asi que lo creamos y luego le redireccionamos a el)
            $thechat=Chats::create([
                "nombre"=>'chat de usuarios-'.Auth::id().'-'.$seller_id,

            ]);
            $thechat->save();
           // Log::info($thechat);

            $uschat=UsuariosChat::create([
                "user_id"=>$seller_id,
                "chat_id"=>$thechat->id,
            ]);
            $uschat->save();
    
            $uschat=UsuariosChat::create([
                "user_id"=>Auth::id(),
                "chat_id"=>$thechat->id,
            ]);
            $uschat->save();


        }
        else{

            $uschat=$userschat2;
        }
        
        

        

        return $uschat;



    }




    public function chatUserStatus(Request $request){
        //obtengo los mensajes nuevos recibidos del usuario 
        Log::info("chatUserStatus");
        Log::info($request->userId);
        $mensajesNuevos=MensajesNuevos::where('user_id',$request->userId)->count();
        $solicitudesNuevas=ChatUserRequest::where('user_requested_id',$request->userId)->count();
        $resultado = array(
            'mensajesNuevos' => $mensajesNuevos,
            'solicitudesNuevas' => $solicitudesNuevas
        );
        return $resultado;
    }

}
