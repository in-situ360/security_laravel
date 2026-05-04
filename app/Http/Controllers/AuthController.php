<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ChatUserRequest;
use App\Models\Chats;
use App\Models\FollowedUser;
use App\Models\NotificationPermission;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Http\Controllers\TranslationsController; 
use App\Models\UserLabel;
use App\Models\BlockedUser;
use App\Models\Reporter;
use App\Models\AppTokens;
use App\Models\ReporterReporvalue;
use App\Models\BannedUser;
use App\Http\Controllers\BrevoController;
use App\Models\NewsleterUser;
use App\Models\UserRegisterLocation;
use App\Models\Rating;
use App\Models\UserBillingData;
use App\Http\Controllers\Api\UserController; 

class AuthController extends Controller
{
    public function signup(Request $request)
    {

        Log::info($request);

        Log::info('LLEGO A signup');

        $request->validate([
            'name' => 'required|string',
            'email' => 'required|string|email|unique:users',
            'password' => 'required|string|confirmed',
        ]);

         Log::info('A1');


        $typeUser=1;
        $surName1='';
        $surName2='';
        $representativeName='';
        if($request->typeUser=='Personal'){

            Log::info("entro Personal");
            $typeUser=1;
            $surName1=$request->surname1;
            $surName2=$request->surname2;
            Log::info($surName1);
            Log::info("----");
        }
        elseif($request->typeUser=='Empresa'){
            Log::info("entro Empresa");
            $typeUser=2;
            $representativeName=$request->representativeName;
            Log::info($representativeName);
        }

        $user = new User([
            'name' => $request->name,
            'surname1' => $surName1,
            'surname2' => $surName2,
            'representativeName' => $representativeName,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'user_type_id'=> $typeUser,
            'languaje'=>$request->language_code,
            'sub_id'=>1
        ]);

        $user->save();
       // Log::info($user);


        //creo la tabla de permisos
        $permisos=NotificationPermission::create(["user_id"=>$user->id,

        ]);
        $permisos->save();


        Log::info("----");


        // Llamada a la función del controlador BrevoController para agregar el contacto
        $brevoController = new BrevoController();
        try {
            $secondName='';

            if($request->typeUser=='Personal'){
                $secondName=$request->surname1;
            }
            else{
                $secondName=$request->representativeName;
            }

            $nlu = NewsleterUser::create([
                'name' => $user->name,
                'surname' => $secondName,
                'email' => $user->email,
                'country' => $request->country,
            ]);

            $brevoController->addContactToBrevoByApp($user->name, $user->email, $secondName, $request->country);
        } catch (\Exception $e) {
            Log::error('Error al agregar contacto a Brevo: ' . $e->getMessage());
        }


        //AÑADO UNA UBICACION POR DEFECTO PARA LAS COLABORACIONES MAS CERCANAS (POR SI NO METIO UBICACION ACTUAL)
        
        $newUserRegisterLocation = UserRegisterLocation::create([
            'user_id' => $user->id,
            'lat' => $request->lat,
            'lng' => $request->lng,
            
        ]);




        //compruebo si es del nuevo tipo de registro para añadir el resto de campos antes de finalizar
        if($request->isCompleteRegister){
            $request->merge(['user_id' => $user->id]);
            $userController = new UserController();
            $contenido=$userController->finishRegistrationUser($request);

        }



        return response()->json([
            'message' => 'Successfully created user!'], 201);
    }

    public function changeUserLanguaje(Request $request){

        $user=User::where('id',Auth::id())->first();
        $user->languaje=$request->language_code;
        $user->save();

        return $user;

    }

    public function login(Request $request)
    {

        $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
            'remember_me' => 'boolean',
        ]);

        $credentials = request(['email', 'password']);

        if (!Auth::attempt($credentials)) {
            return response()->json([
                'message' => 'Unauthorized'], 401);
        }

        $user = $request->user();

        //controlo si esta banneado
        $banned=BannedUser::where('user_id',$user->id)->first();
        if($banned!=null){
            return response()->json([
                'message' => 'Usuario baneado'], 423);
        }


        $tokenResult = $user->createToken('Personal Access Token');

        $user->languaje=$request->language_code;

        $user->save();
        $token = $tokenResult->token;

        if ($request->remember_me) {
            $token->expires_at = Carbon::now()->addWeeks(1);
        }

        $token->save();

        $user->api_token = $tokenResult->accessToken;

        return response()->json($user);
    }

    public function logout(Request $request)
    {

        Log::info("FUNCION LOGOUT: ");
        Log::info($request->all());

        Log::info("FIN DATOS LOGOUT");

        //borro el token del dispositivo en concreto que se desloguea

        \Log::info("LLEGAMOS A BORRAR USUARIO");
        $deletedRows = AppTokens::where('id_usuario', Auth::id())->where('idDevice',$request->idDevice)->delete();
        \Auth::user()->token()->revoke();


        return response()->json(['message' =>
            'Successfully logged out']);
    }

    public function user(Request $request)
    {
        
        $user= /*response()->json(*/$request->user()/*)*/;
        Log::info($user);
        Log::info('>>>>>>>>>>>>>>');

        // Verificar que el usuario existe
        if (!$user) {
            return response()->json(['error' => 'Usuario no encontrado'], 404);
        }

        if($user->languaje!='en'){

            Log::info("entro traducir usuario");
            $translationsController = new TranslationsController();
            $translation = $translationsController->obtainTranslateDescription($user,$user->languaje);
            Log::info($translation);
            Log::info(">>>>>>>>>>>");
            if (!empty($translation)) {
                // Asignar la traducción de nombre si existe
                $user->description = $translation['description'];
                $user->proffesion = $translation['proffesion'];

            }
        }



        $uls=UserLabel::where('user_id', $user->id)/*->take(4)*/->get();

        Log::info("antes de traducir UserLabel");
        if($user->languaje!='en'){

            Log::info("entro traducir UserLabel");
            $translationsController = new TranslationsController();

            foreach ($uls as $ul) {

                $translation = $translationsController->obtainTranslateUserLabel($ul, $user->languaje);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        $ul->value = $translation['value'];
  
                    }
                }
        }

        $user->translateUserLabels=$uls;

        return response()->json($user);
    }


    public function userBillingData(Request $request){


        $UserBillingData=UserBillingData::where('user_id',Auth::id())->first();
        if($UserBillingData){
            return response()->json($UserBillingData);
        }
        else{
            return response()->json(['error' => 'Datos de usuario no encontrado']);
        }
        


    }


    public function deleteUser(Request $request)
{

    Log::info("Entro en deleteUser");
    try {
        // Iniciar transacción para evitar inconsistencias
        DB::beginTransaction();

        // Obtener el ID del usuario autenticado
        $userId = Auth::id();

        $userValoredIds = Rating::where('user_id', $userId)
        ->distinct()
        ->pluck('user_valored_id');

        // 2. Restar 1 en el campo countRatings de cada uno
        foreach ($userValoredIds as $valoredId) {
            User::where('id', $valoredId)->decrement('countRatings', 1);
        }

        // Obtener todos los IDs de chats en los que el usuario participa
        $chatIds = DB::table('usuarios_chats')
            ->where('user_id', $userId)
            ->pluck('chat_id')
            ->toArray();

        // Recorrer cada chat y ejecutar la eliminación
        foreach ($chatIds as $chatId) {
            // Eliminar mensajes nuevos relacionados con el chat
            DB::table('mensajes_nuevos')->where('chat_id', $chatId)->delete();

            // Eliminar mensajes del chat relacionados
            DB::table('mensajes_chat')->where('chat_id', $chatId)->delete();
            DB::table('mensajes_chat')->where('user_id', $userId)->delete();

            // Eliminar registros de usuarios en ese chat
            DB::table('usuarios_chats')->where('chat_id', $chatId)->delete();

            // Finalmente, eliminar el chat en sí mismo
            DB::table('chats')->where('id', $chatId)->delete();
        }



        $pnchatIds = DB::table('usuarios_pn_chats')
            ->where('user_id', $userId)
            ->pluck('pn_chat_id')
            ->toArray();


        // Recorrer cada chat y ejecutar la eliminación
        foreach ($pnchatIds as $chatId) {
            // Eliminar mensajes nuevos relacionados con el chat
            DB::table('pn_mensajes_nuevos')->where('pn_chat_id', $chatId)->delete();

            // Eliminar mensajes del chat relacionados
            DB::table('mensajes_pn_chat')->where('pn_chat_id', $chatId)->delete();

            // Eliminar registros de usuarios en ese chat
            DB::table('usuarios_pn_chats')->where('pn_chat_id', $chatId)->delete();

            // Finalmente, eliminar el chat en sí mismo
            DB::table('pn_chats')->where('id', $chatId)->delete();
        }


        DB::table('pg_mensajes_nuevos')->where('user_id', $userId)->delete();
        DB::table('mensajes_pg_chat')->where('user_id', $userId)->delete();
        DB::table('usuarios_pg_chats')->where('user_id', $userId)->delete();

        DB::table('app_tokens')->where('id_usuario', $userId)->delete();

        // Eliminar al usuario después de haber eliminado todos sus chats
        User::where('id', $userId)->delete();

        // Confirmar la transacción
        DB::commit();

        return response()->json(['success' => 'Usuario y chats eliminados correctamente'], 200);
    } catch (\Exception $e) {
        // Si hay algún error, deshacer la transacción
        DB::rollBack();

        return response()->json(['error' => 'Error al eliminar el usuario y los chats', 'message' => $e->getMessage()], 500);
    }
}



    

    public function obtainOtherUser(Request $request)
    {

        Log::info($request->all());
        Log::info("Entro obtainOtherUser");

        
        $user=User::where('id',$request->userId)->first();




        $solicitud=ChatUserRequest::where('user_id',Auth::id())->where('user_requested_id',$request->userId)->first();

        if($solicitud!=null){
            $user->hasRequest='EXIST';
        }
        else{
            $user->hasRequest='NOT EXIST';
        }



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

        
        $user->hasChat=$chat;
        


       // protected $fillable=["user_followed_id","user_id"];

       $follow=FollowedUser::where('user_followed_id',$request->userId)->where('user_id',Auth::id())->first();

        $user->hasFollow=$follow;


        Log::info("antes de traducir usuario");

        if($request->language_code!='en' /*&& $user->description!=null && $user->description!=''*/){

            Log::info("entro traducir usuario");
            $translationsController = new TranslationsController();
            $translation = $translationsController->obtainTranslateDescription($user,$request->language_code);
            Log::info($translation);
            Log::info(">>>>>>>>>>>");
            if (!empty($translation)) {
                // Asignar la traducción de nombre si existe
                $user->description = $translation['description'];
                $user->proffesion = $translation['proffesion'];

            }
        }



        $uls=UserLabel::where('user_id', $request->userId)->take(4)->get();

        Log::info("antes de traducir UserLabel");
        if($request->language_code!='en'){

            Log::info("entro traducir UserLabel");
            $translationsController = new TranslationsController();

            foreach ($uls as $ul) {

                $translation = $translationsController->obtainTranslateUserLabel($ul, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        $ul->value = $translation['value'];
  
                    }
                }
        }

        $user->translateUserLabels=$uls;

        
        $user->translateUserLabels=$uls;

        return $user;



    }




    public function followUnfollow(Request $request){

       
        if($request->opc==2){

            //crear
            $follow=FollowedUser::create([
                "user_id"=>Auth::id(),
                "user_followed_id"=>$request->userId,
            ]);
            $follow->save();
            return $follow;




        }
        else{

            $follow=FollowedUser::where('user_id',Auth::id())->where('user_followed_id',$request->userId)->first();
            if($follow!=null){

                $follow->delete(); 

            }
            return $follow;

        }
        
        
    }




    public function blockUser(Request $request){

        Log::info($request);
        $userBlocked=BlockedUser::where('user_id',Auth::id())->where('user_blocked_id',$request->userToBlockeId)->first();
        if($userBlocked!=null){
            //return "COINCIDENCE";
            $resultado = array(
                'state' => 'COINCIDENCE',
            );
            return $resultado;
        }
        else{
            $userBlocked=BlockedUser::create(["user_id"=>Auth::id(),
                                                      "user_blocked_id"=>$request->userToBlockeId
                                                    ]);
            $userBlocked->save();

            //return "USERBLOCKED";
            $resultado = array(
                'state' => 'USERBLOCKED',
            );
            return $resultado;

        }


    } 


    public function unlockedUser(Request $request){

        Log::info('unlockedUser');
        Log::info($request);
        $userBlocked=BlockedUser::where('user_id',Auth::id())->where('user_blocked_id',$request->userUnlockedId)->first();
        if($userBlocked!=null){

            $userBlocked->delete();
            //return "COINCIDENCE";
            $resultado = array(
                'state' => 'USERUNLOCKED',
            );
            return $resultado;
        }
        else{
            
            $resultado = array(
                'state' => 'NOCOINCIDENCE',
            );
            return $resultado;

        }


    } 


    public function sendUserReport(Request $request){

        Log::info($request);

        $reportValues = [
            'desnudos_o_actividad_sexual' => 1, // ID 1
            'lenguaje_o_simbolos_que_incitan_al_odio' => 2, // ID 2
            'estafa_o_fraude' => 3, // ID 3
            'violencia_u_organizaciones_peligrosas' => 4, // ID 4
            'venta_de_bienes_ilegales_o_regulados' => 5, // ID 5
            'bullying_o_acoso' => 6, // ID 6
            'infraccion_de_la_propiedad_intelectual' => 7, // ID 7
            'suicidio_o_autolesiones' => 8, // ID 8
            'spam' => 9, // ID 9
            'el_problema_no_aparece_en_la_lista' => 10, // ID 10
        ];
    
        // Filtramos los valores que son `true` en la solicitud para obtener solo los valores a reportar
        $selectedValues = array_keys(array_filter($request->all(), fn($value) => $value === true));
        
        // Creamos el nuevo reporte
        $reporter = Reporter::create([
            'user_id' => Auth::id(),
            'user_reported_id' => $request->userToReportId,
            'description' => 'Reporte automático basado en selección de valores',
        ]);
    
        // Preparamos los IDs de ReporterReporvalue para los valores seleccionados
        $reporvalueIds = array_map(fn($field) => $reportValues[$field] ?? null, $selectedValues);
    
        // Filtramos posibles `null` si no existen IDs en `reportValues`
        $reporvalueIds = array_filter($reporvalueIds);
    
        // Ya que las relaciones están definidas en el modelo, se puede usar `attach` para vincular
        // Associar los reporvalues al reporte utilizando la tabla pivote existente
        $reporter->reporvalues()->attach($reporvalueIds);
    
        // Devolvemos el resultado
        $resultado = [
            'state' => 'USERREPORTED',
            'reporter_id' => $reporter->id,
            'reporvalues' => $reporvalueIds,
        ];
    
        Log::info('Reporte enviado: ', $resultado);

        
        return $resultado;

    }
}
