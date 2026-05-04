<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MensajesNuevos;
use App\Models\NotificationsNuevas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\AppTokens;
use App\Models\PushNotifications;
use App\Models\UserNotification;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\TranslationsController; 
use Illuminate\Support\Facades\DB;


class NotificationsNuevasController extends Controller
{
    public function index(){
        $notificacionesNuevas =  NotificationsNuevas::where('user_id', Auth::id())->get();

        return count($notificacionesNuevas);
    }

    public function store(Request $request){
    }

    public function show($id){
        $bool =  NotificationsNuevas::where('notification_id', $id)->where('user_id', Auth::id())->delete();


        if ($bool){
            return response()->json([
                'message' => 'Notificación marcada como vista'], 200);

        }else{
            return response()->json([
                'message' => 'No se ha marcar como vista la notificación'], 500);

        }
    }

    public function update(Request $request){
    }

    public function destroy($id){
        $borrado=NotificationsNuevas::where('user_id',Auth::id())->delete();

        if ($borrado){
            return response()->json([
                'message' => 'Notificaciones vistas'], 201);

        }else{
            return response()->json([
                'message' => 'No se ha podido marcar como vistas las notificaciones'], 201);

        }

    }

    public function sendNewFolderNotification($userReceId,$data,$permissions)
    {
        Log::info('------------');
        Log::info($userReceId);
        Log::info($permissions);
        Log::info('------------');
        $msg_payload = $data;
        $users = User::find($userReceId);

        $registerTokensAppUsers = AppTokens::where('id_usuario', $userReceId)->get();

        //Enviamos las notificaciones
        if($registerTokensAppUsers){

            $messaging = app('firebase.messaging');
            $response = (new \App\Models\PushNotifications($messaging))->sendNewFolderNotification($registerTokensAppUsers, $msg_payload,$permissions);
            
        }
        
        return response()->json([
            'message' => 'Successfully created Notification!'], 201);
    }


    public function sendNewProjectNotification($userReceId,$data,$userId)
    {
        Log::info('------------');
        Log::info($userReceId);
        Log::info($userId);
        Log::info('------------');
        $msg_payload = $data;
        $users = User::find($userReceId);

        $registerTokensAppUsers = AppTokens::where('id_usuario', $userReceId)->get();

        //Enviamos las notificaciones
        if($registerTokensAppUsers){

            $messaging = app('firebase.messaging');
            $response = (new \App\Models\PushNotifications($messaging))->sendNewProjectNotification($registerTokensAppUsers, $msg_payload,$userId);
            
        }
        
        return response()->json([
            'message' => 'Successfully created Notification!'], 201);
    }



    public function sendNewChatRequesNotification($userReceId,$data,$userId)
    {
        Log::info('------------');
        Log::info($userReceId);
        Log::info($userId);
        Log::info('------------');
        $msg_payload = $data;
        $users = User::find($userReceId);

        $registerTokensAppUsers = AppTokens::where('id_usuario', $userReceId)->get();

        //Enviamos las notificaciones
        if($registerTokensAppUsers){

            $messaging = app('firebase.messaging');
            $response = (new \App\Models\PushNotifications($messaging))->sendNewChatRequesNotification($registerTokensAppUsers, $msg_payload,$userId);
            
        }
        
        return response()->json([
            'message' => 'Successfully created Notification!'], 201);
    }


    public function sendChatRequestedAcceptedNotification($userReceId,$data,$userId)
    {

        Log::info("3");
        Log::info($userId);
        //dd('ha llegado');
        
        $msg_payload = $data;

        

        //dd("hola");
        $users = User::find($userReceId);


        //Log::info($users);
        

        $registerTokensAppUsers = AppTokens::where('id_usuario', $userReceId)->get();

        //Log::info($registerTokensAppUsers);

        //Enviamos las notificaciones
        if($registerTokensAppUsers){

            Log::info("4");
        Log::info($userId);
            $messaging = app('firebase.messaging');
            $response = (new \App\Models\PushNotifications($messaging))->sendChatRequestedAcceptedNotification($registerTokensAppUsers, $msg_payload,$userId);
            //Log::info($response);
        }
        //return redirect()->back()->with('message', 'Notificación enviada');
        return response()->json([
            'message' => 'Successfully created Notification!'], 201);
    }



    public function sendChatNotification($userReceId,$data)
    {

        //dd('ha llegado');
        
        $msg_payload = $data;

        

        //dd("hola");
        $users = User::find($userReceId);


        //Log::info($users);
        

        $registerTokensAppUsers = AppTokens::where('id_usuario', $userReceId)->get();

        //Log::info($registerTokensAppUsers);

        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>registerTokensAppUsers");
        Log::info($registerTokensAppUsers);
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");

        //Enviamos las notificaciones
        if($registerTokensAppUsers){
            $messaging = app('firebase.messaging');
            $response = (new \App\Models\PushNotifications($messaging))->sendNotifications($registerTokensAppUsers, $msg_payload);
            //Log::info($response);
        }
        //return redirect()->back()->with('message', 'Notificación enviada');
        return response()->json([
            'message' => 'Successfully created Notification!'], 201);
    }





    public function sendChatNotification2($userReceId,$data,$idDevice)
    {

        //dd('ha llegado');
        
        $msg_payload = $data;

        

        //dd("hola");
        $users = User::find($userReceId);


        //Log::info($users);
        

        $registerTokensAppUsers = AppTokens::where('id_usuario', $userReceId)->where('idDevice','!=',$idDevice)->get();

        //Log::info($registerTokensAppUsers);

        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>registerTokensAppUsers");
        Log::info($registerTokensAppUsers);
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");

        //Enviamos las notificaciones
        if($registerTokensAppUsers){
            $messaging = app('firebase.messaging');
            $response = (new \App\Models\PushNotifications($messaging))->sendNotifications($registerTokensAppUsers, $msg_payload);
            //Log::info($response);
        }
        //return redirect()->back()->with('message', 'Notificación enviada');
        return response()->json([
            'message' => 'Successfully created Notification!'], 201);
    }





    public function sendDeleteChatMessageNotification($userReceId, $data, $idDevice)
    {
        $msg_payload = $data;

        $registerTokensAppUsers = AppTokens::where('id_usuario', $userReceId)->get();

        Log::info("Tokens encontrados para usuario {$userReceId}: " . json_encode($registerTokensAppUsers));

        if ($registerTokensAppUsers->isNotEmpty()) {
            $messaging = app('firebase.messaging');
            $notifier = new \App\Models\PushNotifications($messaging);

            $notifier->sendNotificationsDelete($registerTokensAppUsers, $msg_payload);
          
        }

        /*return response()->json([
            'message' => 'Successfully created Notification!'
        ], 201);*/
    }


    public function sendDeleteChatMessageNotifications($userReceId, $chatId, $chatMessId,$typeNotification)
    {
        

        $registerTokensAppUsers = AppTokens::where('id_usuario', $userReceId)->get();

        Log::info("Tokens encontrados para usuario {$userReceId}: " . json_encode($registerTokensAppUsers));

        if ($registerTokensAppUsers->isNotEmpty()) {
            $messaging = app('firebase.messaging');
            $notifier = new \App\Models\PushNotifications($messaging);

            $notifier->sendNotificationsDeleteTypeChat($registerTokensAppUsers, $chatId, $chatMessId, $typeNotification);
          
        }

        
    }

    /*app(NotificationsNuevasController::class)->sendDeleteChatMessageNotifications(
        $usuarioDestinatarioId,
        $chatId,
        $chatMessId,
        'ChatMessDeleteNotificacion'
    );*/







    public function sendProjectEndDateNotification($userReceId,$data,$permissions)
    {
        Log::info('------------');
        Log::info($userReceId);
        Log::info($permissions);
        Log::info('------------');
        $msg_payload = $data;
        $users = User::find($userReceId);

        $registerTokensAppUsers = AppTokens::where('id_usuario', $userReceId)->get();

        //Enviamos las notificaciones
        if($registerTokensAppUsers){

            $messaging = app('firebase.messaging');
            $response = (new \App\Models\PushNotifications($messaging))->sendProjectEndDateNotification($registerTokensAppUsers, $msg_payload,$permissions);
            
        }
        
        return response()->json([
            'message' => 'Successfully created Notification!'], 201);
    }

    public function sendProjectNearEndDateNotification($userReceId,$data,$permissions)
    {
        Log::info('------------');
        Log::info($userReceId);
        Log::info($permissions);
        Log::info('------------');
        $msg_payload = $data;
        $users = User::find($userReceId);

        $registerTokensAppUsers = AppTokens::where('id_usuario', $userReceId)->get();


        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>registerTokensAppUsers");
        Log::info($registerTokensAppUsers);
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");

        //Enviamos las notificaciones
        if($registerTokensAppUsers){

            $messaging = app('firebase.messaging');
            $response = (new \App\Models\PushNotifications($messaging))->sendProjectNearEndDateNotification($registerTokensAppUsers, $msg_payload,$permissions);
            
        }
        
        return response()->json([
            'message' => 'Successfully created Notification!'], 201);
    }



    public function deleteNotification(Request $request)
    {
        //Log::info($request);
        $notificationId = $request->input('notificationId'); 
        $deleted = DB::table('notifications')->where('id', $notificationId)->delete();
        if ($deleted) {
            return response()->json(['message' => 'Successfully deleted Notification!'], 200);
        } else {
            return response()->json(['message' => 'Notification not found.'], 404);
        }
    }

    public function markAllNotificationRead(Request $request)
    {
        
       
        $updated = DB::table('notifications')
        ->where('user_id', Auth::id())  
        ->where('read', 0)               
        ->update([
            'read' => 1      
        ]);
        return response()->json(['message' => 'Successfully updated Notifications!'], 200);
       
    }

    public function markNotificationRead(Request $request)
    {
        //Log::info($request);
        $notificationId = $request->input('notificationId'); 
        $not = Notification::where('id', $notificationId)->first();
        if ($not) {
            $not->read=true;
            $not->save();
            return response()->json(['message' => 'Successfully update Notification!'], 200);
        } else {
            return response()->json(['message' => 'Notification not found.'], 404);
        }
    }


    public function obtainUserNotifications(Request $request)
    {
        Log::info($request);
        Log::info(Auth::id());
        $notifications=[];
        $notifications = Notification::query();
        $notifications=$notifications->where('user_id', Auth::id());

        

        
        
            

        $notificationsIds=$notifications->whereNotIn('id', $request->notificationsIds)->orderBy('id', 'desc')->limit(4)->pluck('id');
        $notifications=$notifications->whereNotIn('id', $request->notificationsIds)->orderBy('id', 'desc')->limit(4)->get();

        //language_code
        if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            
            foreach ($notifications as $not) {
                $translation = $translationsController->obtainTranslateNotification($not, $request->language_code);

                if (!empty($translation)) {
                    // Asignar la traducción de nombre si existe
                        Log::info('TRADUCCION PASADA:');
                        Log::info($translation);
                        $not->title = $translation['title'];
                        $not->description = $translation['description'];
                        Log::info('TRADUCCION NOTIFICACION:'.$not);
                    }
            }
        }
        
        $resultado = array(
            'notifications' => $notifications,
            'notificationsIds' => $notificationsIds
        );

        return $resultado;
    }


    public function obtainAllUserNotifications(Request $request)
    {
        Log::info($request);
        Log::info(Auth::id());
        $notifications=[];
        $pendingNotifications=[];
        $notifications = Notification::query();
        $notifications=$notifications->where('user_id', Auth::id());

        $totalNotificacionesDisponibles = $notifications->count();

        $notificationsIds=$notifications->whereNotIn('id', $request->notificationsIds)->orderBy('id', 'desc')->limit(20)->pluck('id');
        $notifications=$notifications->whereNotIn('id', $request->notificationsIds)->orderBy('id', 'desc')->limit(20)->get();

        

        //language_code
        if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            
            foreach ($notifications as $not) {
                $translation = $translationsController->obtainTranslateNotification($not, $request->language_code);

                if (!empty($translation)) {
                    $not->title = $translation['title'];
                    $not->description = $translation['description'];
                }
                else{
                    $pendingNotifications[] = $not->id;
                }
            }
        }
        
        $resultado = array(
            'notifications' => $notifications,
            'notificationsIds'=>$notificationsIds,
            'pendingNotifications'=>$pendingNotifications,
            'totalNotifications' => $totalNotificacionesDisponibles,
        );

        return $resultado;
    }



    public function translateAllUserNotifications(Request $request)
    {
        Log::info($request);
        Log::info(Auth::id());
        $notifications=[];
        $pendingNotifications=[];
        $notifications = Notification::query();
        $notifications=$notifications->where('user_id', Auth::id());
        $notifications=$notifications->orderBy('id', 'desc')->get();
        //language_code
        if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            
            foreach ($notifications as $not) {
                $translation = $translationsController->obtainTranslatePendingNotifications/*obtainTranslateNotification*/($not, $request->language_code);

                if (!empty($translation)) {
                    $not->title = $translation['title'];
                    $not->description = $translation['description'];
                }
                else{
                    $pendingNotifications[] = $not->id;
                }
            }
        }
        
        $resultado = array(
            'state' => 'translated',
            
        );

        return $resultado;
    }

    public function obtainPendingNotifications(Request $request)
    {
        Log::info("obtainPendingNotifications");
        Log::info($request);
        Log::info(Auth::id());
        $notifications=[];
        $pendingNotifications=[];
        $notifications = Notification::query();
        $notifications=$notifications->whereIn('id', $request->pendingNotifications);
        $notifications=$notifications->orderBy('id', 'desc')->get();

        //language_code
        if($request->language_code!='en'){
             Log::info("ENTRO IF CONTROLER");
            $translationsController = new TranslationsController();
            
            foreach ($notifications as $not) {
                $translation = $translationsController->obtainTranslatePendingNotifications($not, $request->language_code);

                if (!empty($translation)) {
                    $not->title = $translation['title'];
                    $not->description = $translation['description'];
                }
                
            }
        }
        
        $resultado = array(
            'notifications' => $notifications,
        );

        return $resultado;
    }



    public function sendRatingNotification($userReceId,$data)
    {
        //Log::info("3");
       
        //dd('ha llegado');
        $msg_payload = $data;
        //dd("hola");
        $users = User::find($userReceId);
        //Log::info($users);
        $registerTokensAppUsers = AppTokens::where('id_usuario', $userReceId)->get();
        //Log::info($registerTokensAppUsers);
        //Enviamos las notificaciones
        if($registerTokensAppUsers){
            //Log::info("4");
           
            $messaging = app('firebase.messaging');
            $response = (new \App\Models\PushNotifications($messaging))->sendRatingNotification($registerTokensAppUsers, $msg_payload,$userReceId);
            //Log::info($response);
        }
        //return redirect()->back()->with('message', 'Notificación enviada');
        return response()->json(['message' => 'Successfully created Notification!'], 201);
    }




    public function getNewUserNoifications(Request $request){

        $notificationsCount=Notification::where('user_id', Auth::id())->where('read',0)->count();


        return response()->json(['count' => $notificationsCount], 201);
    }

}
