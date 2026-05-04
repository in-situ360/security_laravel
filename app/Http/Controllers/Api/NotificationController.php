<?php

namespace App\Http\Controllers\Api;

use App\Models\AppTokens;
use App\Http\Controllers\Controller;

use App\Models\Notification;
use App\Models\NotificationsNuevas;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\PushNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Log;

class NotificationController extends Controller
{

    public function index(){
        $userNotifications = UserNotification::where('user_id', Auth::id())->pluck('notification_id');

        $notifications = Notification::whereIn('id', $userNotifications)->orderBy('created_at', 'DESC')->get();


        foreach ($notifications as $notification){
            $notificaciones_nuevas = NotificationsNuevas::where('user_id', Auth::id())->where('notification_id', $notification->id)->first();

            if ($notificaciones_nuevas){
                $notification->nueva = 1;
            }else{
                $notification->nueva = 0;
            }
        }

        return $notifications;

    }

    public function destroy($id){
        $bool = UserNotification::where('notification_id', $id)->where('user_id', Auth::id())->delete();

        if ($bool){
            return response()->json([
                'message' => 'Notificación eliminada correctamente'], 200);

        }else{
            return response()->json([
                'message' => 'No se ha podido eliminar la notificación'], 500);

        }
    }

    public function storeToken(Request $request)
    {

        Log::info("storeToken");
        Log::info($request->all());
        $registerToken = $request->registerToken;
        $platform = $request->platform;

        //$deletedRows = AppTokens::where('id_usuario', Auth::id())->delete();
        $deletedRows = AppTokens::where('id_usuario', Auth::id())->where('idDevice',$request->idenDispositivo)->delete();

        $token = new AppTokens([
            'id_usuario' => Auth::id(),
            'platform' => $platform,
            'idDevice'=>$request->idenDispositivo,
            'registerToken' => $registerToken
        ]);

        $token->save();

        return response()->json(
            ['respuesta' => 'Creado token de usuario']
        );
    }


    public function sendNotificationAll(Request $request)
    {
        if ($request->personalizada && $request->personalizada == 'on'){
            return $this->sendOnlyUsersSelected($request);
        }else{
            return $this->sendAll($request);
        }
    }

    public function sendAll(Request $request)
    {
        $registerTokensAppUsers = AppTokens::all();
        $response = "Notificaciónes enviadas";
        $msg_payload = array(
            'mtitle' => $request->mtitle,
            'mdesc' => $request->mdesc,
            'data' => array(
                'url' => '/notifications'
            ),
        );

        $notification = Notification::create([
            'title' => $request->mtitle,
            'description' => $request->mtitle,
            'user_id' => Auth::id(),
        ]);

        $users = User::all();

        User::addNotificationsToUsers($users, $notification->id);

        $registerTokensAppUsers = DB::select("select * from app_tokens");
        $registerTokensAppUsers = AppTokens::all();

        //Enviamos las notificaciones
        if($registerTokensAppUsers){
            $messaging = app('firebase.messaging');
            $response = (new \App\Models\PushNotifications($messaging))->sendNotifications($registerTokensAppUsers, $msg_payload);
        }

        return redirect()->back()->with('message', 'Notificación enviada');
    }


    public function sendOnlyUsersSelected(Request $request)
    {
        $msg_payload = array(
            'mtitle' => $request->mtitle,
            'mdesc' => $request->mdesc,
            'data' => [
                'url' => '/notifications'
            ]
        );

        $notification = Notification::create([
            'title' => $request->mtitle,
            'description' => $request->mtitle,
            'user_id' => Auth::id(),
        ]);


        $users = User::whereIn('id', $request->users)->get();

        User::addNotificationsToUsers($users, $notification->id);

        $registerTokensAppUsers = AppTokens::whereIn('id_usuario', $request->users)->get();


        //Enviamos las notificaciones
        if($registerTokensAppUsers){
            $messaging = app('firebase.messaging');
            $response = (new \App\Models\PushNotifications($messaging))->sendNotifications($registerTokensAppUsers, $msg_payload);
        }
        return redirect()->back()->with('message', 'Notificación enviada');
    }


    public function sendEmail(Request $request)
    {

        Log::info($request);
        $credentials = ['email' => $request->email];
       /* $response = Password::sendResetLink($credentials, function (Message $message) {
            $message->subject($this->getEmailSubject());
        });*/
        
        
        
        $currentLocale = app()->getLocale();
        if($request->has('language')){
            $locale = strtolower($request->language) === 'en' || strtolower($request->language) === 'en' ? 'en' : 'es';
            app()->setLocale($locale);
        }
        
        
        $credentials = ['email' => $request->email];
       /* $response = Password::sendResetLink($credentials, function (Message $message) {
            $message->subject($this->getEmailSubject());
        });*/
        $response = Password::sendResetLink(
            $request->only('email')
        );


        return response()->json(['status' => trans($response)]);

    }

}
