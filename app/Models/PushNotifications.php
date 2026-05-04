<?php
// Server file
namespace App\Models;

use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;

use Kreait\Firebase\Messaging\Notification;
use App\Models\NotificationPermission;
use Kreait\Firebase\Messaging\RawMessageFromArray;




class PushNotifications {



    // Change the above three vriables as per your app.

    public function __construct(Messaging $messaging) {

        $this->messaging = $messaging;


    }


    public function sendNewFolderNotification($users,$msg_payload,$permissions){
        $response="Notifications send";
        Log::info("response messaging " . json_encode($msg_payload));



        foreach($users as $user) {
            try {
                $theNot=Notification::create($msg_payload['mtitle'], $msg_payload['mdesc']);

                //compruebo si tiene los permisos necesarios para enviara una notificacion
                //Log::info($user->id);
                //Log::info("6");
                //Log::info($userId);
                $thePermissions=$permissions;
                //Log::info($permissions);
                if($msg_payload['data']['tipoNotificacion']=='FolderNewNotificacion'){
                    Log::info("Entro en FolderNewNotificacion");

                    if($thePermissions!=null){
                        if($thePermissions->has_new_folders==1){
                            Log::info("TIENE PERMISO PARA RECIBIR NOTIFICACION");
                            $message = CloudMessage::withTarget('token', $user->registerToken)
                            ->withNotification($theNot)
                            ->withData($msg_payload['data']);
                            $response = $this->messaging->send($message);
                        }

                    }
                    else{
                        Log::info("FolderNewNotificacion:NO TIENE TUPLA DE PERMISOS DE NOTIFICACION");
                    }
                    

                }
                Log::info("------------------------------------------------------");

                
            } catch (\Exception $e) {
                Log::error("Failed to send notification to user with token {$user->registerToken}: " . $e->getMessage());
            }
        }
        return $response;
    }



    public function sendProjectEndDateNotification($users,$msg_payload,$permissions){
        $response="Notifications send";
        Log::info("response messaging " . json_encode($msg_payload));



        foreach($users as $user) {
            try {
                $theNot=Notification::create($msg_payload['mtitle'], $msg_payload['mdesc']);

                //compruebo si tiene los permisos necesarios para enviara una notificacion
                //Log::info($user->id);
                //Log::info("6");
                //Log::info($userId);
                $thePermissions=$permissions;
                //Log::info($permissions);
                if($msg_payload['data']['tipoNotificacion']=='ProjectEndDateNotificacion'){
                    Log::info("Entro en ProjectEndDateNotificacion");

                    if($thePermissions!=null){
                        if($thePermissions->has_project_end_date==1){
                            Log::info("TIENE PERMISO PARA RECIBIR NOTIFICACION");
                            $message = CloudMessage::withTarget('token', $user->registerToken)
                            ->withNotification($theNot)
                            ->withData($msg_payload['data']);
                            $response = $this->messaging->send($message);
                        }

                    }
                    else{
                        Log::info("ProjectEndDateNotificacion:NO TIENE TUPLA DE PERMISOS DE NOTIFICACION");
                    }
                    

                }
                Log::info("------------------------------------------------------");

                
            } catch (\Exception $e) {
                Log::error("Failed to send notification to user with token {$user->registerToken}: " . $e->getMessage());
            }
        }
        return $response;
    }


    public function sendProjectNearEndDateNotification($users,$msg_payload,$permissions){
        $response="Notifications send";
        Log::info("response messaging " . json_encode($msg_payload));



        foreach($users as $user) {
            try {
                $theNot=Notification::create($msg_payload['mtitle'], $msg_payload['mdesc']);

                //compruebo si tiene los permisos necesarios para enviara una notificacion
                //Log::info($user->id);
                //Log::info("6");
                //Log::info($userId);
                $thePermissions=$permissions;
                //Log::info($permissions);
                if($msg_payload['data']['tipoNotificacion']=='ProjectNearEndDateNotificacion'){
                    Log::info("Entro en ProjectNearEndDateNotificacion");

                    if($thePermissions!=null){
                        if($thePermissions->has_previous_project_end_date==1){
                            Log::info("TIENE PERMISO PARA RECIBIR NOTIFICACION");
                            $message = CloudMessage::withTarget('token', $user->registerToken)
                            ->withNotification($theNot)
                            ->withData($msg_payload['data']);
                            $response = $this->messaging->send($message);
                        }

                    }
                    else{
                        Log::info("ProjectNearEndDateNotificacion:NO TIENE TUPLA DE PERMISOS DE NOTIFICACION");
                    }
                    

                }
                Log::info("------------------------------------------------------");

                
            } catch (\Exception $e) {
                Log::error("Failed to send notification to user with token {$user->registerToken}: " . $e->getMessage());
            }
        }
        return $response;
    }


    public function sendNewProjectNotification($users,$msg_payload,$userId){
        $response="Notifications send";
        Log::info("response messaging " . json_encode($msg_payload));



        foreach($users as $user) {
            try {
                $theNot=Notification::create($msg_payload['mtitle'], $msg_payload['mdesc']);

                //compruebo si tiene los permisos necesarios para enviara una notificacion
                //Log::info($user->id);
                //Log::info("6");
                //Log::info($userId);
                $permissions=NotificationPermission::where('user_id',$userId)->first();
                //Log::info($permissions);
                if($msg_payload['data']['tipoNotificacion']=='ProjectNewNotificacion'){
                    Log::info("Entro en ProjectNewNotificacion");

                    if($permissions->has_project_requests==1){
                        Log::info("TIENE PERMISO PARA RECIBIR NOTIFICACION");
                        $message = CloudMessage::withTarget('token', $user->registerToken)
                        ->withNotification($theNot)
                        ->withData($msg_payload['data']);
                        $response = $this->messaging->send($message);
                    }

                }
                Log::info("------------------------------------------------------");

                
            } catch (\Exception $e) {
                Log::error("Failed to send notification to user with token {$user->registerToken}: " . $e->getMessage());
            }
        }
        return $response;
    }


    public function sendNewChatRequesNotification($users,$msg_payload,$userId){
        $response="Notifications send";
        Log::info("response messaging " . json_encode($msg_payload));



        foreach($users as $user) {
            try {
                $theNot=Notification::create($msg_payload['mtitle'], $msg_payload['mdesc']);

                //compruebo si tiene los permisos necesarios para enviara una notificacion
                //Log::info($user->id);
                //Log::info("6");
                //Log::info($userId);
                $permissions=NotificationPermission::where('user_id',$userId)->first();
                //Log::info($permissions);
                if($msg_payload['data']['tipoNotificacion']=='ChatNewRequestNotificacion'){
                    Log::info("Entro en ChatNewRequestNotificacion");

                    if($permissions->has_chat_requests==1){
                        Log::info("TIENE PERMISO PARA RECIBIR NOTIFICACION");
                        $message = CloudMessage::withTarget('token', $user->registerToken)
                        ->withNotification($theNot)
                        ->withData($msg_payload['data']);
                        $response = $this->messaging->send($message);
                    }

                }
                Log::info("------------------------------------------------------");

                
            } catch (\Exception $e) {
                Log::error("Failed to send notification to user with token {$user->registerToken}: " . $e->getMessage());
            }
        }
        return $response;
    }

    public function sendChatRequestedAcceptedNotification($users,$msg_payload,$userId){
        $response="Notifications send";

        Log::info("5");
        Log::info($userId);

        Log::info("response messaging " . json_encode($msg_payload));



        foreach($users as $user) {
            try {
                $theNot=Notification::create($msg_payload['mtitle'], $msg_payload['mdesc']);

                //compruebo si tiene los permisos necesarios para enviara una notificacion
                Log::info($user->id);
                Log::info("6");
                Log::info($userId);
                $permissions=NotificationPermission::where('user_id',$userId)->first();
                Log::info($permissions);
                if($msg_payload['data']['tipoNotificacion']=='ChatAcceptedNotificacion'){
                    Log::info("Entro en ChatAcceptedNotificacion");

                    if($permissions->has_chat_requests_accepted==1){
                        Log::info("TIENE PERMISO PARA RECIBI NOTIFICACION");

                    $message = CloudMessage::withTarget('token', $user->registerToken)
                    ->withNotification($theNot)
                    ->withData($msg_payload['data']);
                    $response = $this->messaging->send($message);
                    }

                }
                Log::info("------------------------------------------------------");

                /*$message = CloudMessage::withTarget('token', $user->registerToken)
                    ->withNotification($theNot)
                    ->withData($msg_payload['data']);
                $response = $this->messaging->send($message);*/
            } catch (\Exception $e) {
                Log::error("Failed to send notification to user with token {$user->registerToken}: " . $e->getMessage());
            }
        }
        return $response;
    }


    public function sendRatingNotification($users,$msg_payload,$userId){
        $response="Notifications send";
        //Log::info("5");
        //Log::info($userId);
        //Log::info("response messaging " . json_encode($msg_payload));
        $permissions=NotificationPermission::where('user_id',$userId)->first();
        foreach($users as $user) {
            try {
                $theNot=Notification::create($msg_payload['mtitle'], $msg_payload['mdesc']);
                //compruebo si tiene los permisos necesarios para enviara una notificacion
               // Log::info($user->id);
                //Log::info("6");
                //Log::info($userId);
                
                //Log::info($permissions);
                if($msg_payload['data']['tipoNotificacion']=='RatingSentNotificacion'){
                   // Log::info("Entro en ChatAcceptedNotificacion");
                    if($permissions->has_ratings==1){
                        //Log::info("TIENE PERMISO PARA RECIBIR NOTIFICACION");
                        $message = CloudMessage::withTarget('token', $user->registerToken)
                        ->withNotification($theNot)
                        ->withData($msg_payload['data']);
                        $response = $this->messaging->send($message);
                    }

                }
                
            } catch (\Exception $e) {
                Log::error("Failed to send notification to user with token {$user->registerToken}: " . $e->getMessage());
            }
        }
        return $response;
    }








    public function sendNotifications($users,$msg_payload){
        //Log::info("LLEGO A SEND NOTIFICATIONS");
        //Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        //Log::info("comienza push notifications");
        $response="Notifications send";


        Log::info("response messaging " . json_encode($msg_payload));



        foreach($users as $user) {
            try {
                $theNot=Notification::create($msg_payload['mtitle'], $msg_payload['mdesc']);

                //compruebo si tiene los permisos necesarios para enviara una notificacion
              //  Log::info($user->id);
              //  $permissions=NotificationPermission::where('user_id',$user->id)->first();
              //  Log::info($permissions);
               // if($msg_payload['data']['tipoNotificacion']=='ChatAcceptedNotificacion'){
                //    Log::info("Entro en ChatAcceptedNotificacion");

                 //   if($permissions->has_chat_requests_accepted==1){
                   //     Log::info("TIENE PERMISO PARA RECIBI NOTIFICACION");

                    $message = CloudMessage::withTarget('token', $user->registerToken)
                    ->withNotification($theNot)
                    ->withData($msg_payload['data']);
                    $response = $this->messaging->send($message);
                    
                    
                 //   }

               // }
               // Log::info("------------------------------------------------------");

                /*$message = CloudMessage::withTarget('token', $user->registerToken)
                    ->withNotification($theNot)
                    ->withData($msg_payload['data']);
                $response = $this->messaging->send($message);*/
            } catch (\Exception $e) {
                
                
                Log::error("Failed to send notification to user with token {$user->registerToken}: " . $e->getMessage());
            }
        }
        return $response;
    }


    public function sendNotificationsDelete($users,$msg_payload){
        //Log::info("LLEGO A SEND NOTIFICATIONS");
        //Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        //Log::info("comienza push notifications");
        $response="Notifications send";


        Log::info("response messaging " . json_encode($msg_payload));



        foreach($users as $user) {
            try {


                

                $theNot=Notification::create($msg_payload['mtitle'], $msg_payload['mdesc']);
                $message = CloudMessage::withTarget('token', $user->registerToken)
                    ->withNotification($theNot)
                    ->withData($msg_payload['data']);
                    $response = $this->messaging->send($message);
                    
                    
                    
                 //   }

               // }
               // Log::info("------------------------------------------------------");

               
            } catch (\Exception $e) {
                
                
                Log::error("Failed to send notification to user with token {$user->registerToken}: " . $e->getMessage());
            }
        }
        return $response;
    }

   /* public function sendNotificationsDelete($users, $msg_payload)
{
    $response = "Notifications send";
    Log::info("🟡 Enviando notificación silenciosa con payload: " . json_encode($msg_payload));

    foreach ($users as $user) {
        try {
            // Construimos el mensaje con solo DATA si es 'ChatMessDeleteNotificacion'
            if ($msg_payload['data']['tipoNotificacion'] === 'ChatMessDeleteNotificacion') {
                $dataPayload = array_merge($msg_payload['data'], [
                    'content_available' => true,
                    'priority' => 'high'
                ]);

                $message = CloudMessage::withTarget('token', $user->registerToken)
                    ->withData($dataPayload); // Notificación silenciosa

                Log::info("🟢 Notificación silenciosa enviada a: {$user->registerToken}");
            } else {
                // Notificación normal con banner
                $theNot = Notification::create($msg_payload['mtitle'], $msg_payload['mdesc']);
                $message = CloudMessage::withTarget('token', $user->registerToken)
                    ->withNotification($theNot)
                    ->withData($msg_payload['data']);

                Log::info("🔵 Notificación normal enviada a: {$user->registerToken}");
            }

            $response = $this->messaging->send($message);

        } catch (\Exception $e) {
            Log::error("❌ Error al enviar notificación a {$user->registerToken}: " . $e->getMessage());
        }
    }

    return $response;
}*/

/*public function sendNotificationsDelete($users, $msg_payload)
{
    $response = "Notifications send";
    Log::info("🟡 Enviando notificación con payload: " . json_encode($msg_payload));

    foreach ($users as $user) {
        try {
            $dataAsString = array_map('strval', $msg_payload['data']); // 👈 convertir todo a string

            if ($dataAsString['tipoNotificacion'] === 'ChatMessDeleteNotificacion') {
                $rawMessage = new RawMessageFromArray([
                    'token' => $user->registerToken,
                    'apns' => [
                        'headers' => [
                            'apns-priority' => '5',
                        ],
                        'payload' => [
                            'aps' => [
                                'content-available' => 1,
                            ],
                        ],
                    ],
                    'data' => $dataAsString,
                ]);

                $response = $this->messaging->send($rawMessage);
                Log::info("🟢 Notificación silenciosa enviada a: {$user->registerToken}");
            } else {
                $theNot = Notification::create($msg_payload['mtitle'], $msg_payload['mdesc']);

                $message = CloudMessage::withTarget('token', $user->registerToken)
                    ->withNotification($theNot)
                    ->withData($dataAsString);

                $response = $this->messaging->send($message);
                Log::info("🔵 Notificación normal enviada a: {$user->registerToken}");
            }

        } catch (\Exception $e) {
            Log::error("❌ Error al enviar notificación a {$user->registerToken}: " . $e->getMessage());
        }
    }

    return $response;
}*/




    // Sends Push notification for Android users
    public static function android($data, $reg_id) {

        $url = 'https://fcm.googleapis.com/fcm/send';

        $message = array(
            'title' => $data['mtitle'],
            'message' => $data['mdesc'],
            'notId' => rand(1, 100),
            //'apiData' => $data['data'],
            'msgcnt' => 1,
            'vibrate' => 1
        );

        /* $message = array(
            'title' => $data['mtitle'],
            'message' => $data['mdesc'],
            'notId' => rand(1, 100),
            'tickerText' => '',
            'msgcnt' => 1,
            'vibrate' => 1
        ); */

        $headers = array(
            'Authorization: key=' .self::$API_ACCESS_KEY,
            'Content-Type: application/json'
        );

        // campos que se van a enviar a FCM
        $fields = array(
            'registration_ids' => array($reg_id),
            'data' => $message,
            'priority'=>'high'
        );

        return self::useCurl($url, $headers, json_encode($fields));
    }

    // Sends Push notification for iOS Firebase users
    public static function iOS_Firebase($data, $reg_id) {

        $url = 'https://fcm.googleapis.com/fcm/send';

        $message = array(
            'title' => $data['mtitle'],
            'body' => $data['mdesc'],
            //'apiData' => $data['data'],
            'sound' => 'default'
        );

        $headers = array(
            'Authorization: key=' .self::$API_ACCESS_KEY,
            'Content-Type: application/json'
        );

        // campos que se van a enviar a FCM (distinto formato respecto a Android)
        $fields = array(
            'registration_ids' => array($reg_id),
            'notification' => $message,
            'data' => array('prueba' => '123456'),
            'priority' => 'high'
        );

        return self::useCurl($url, $headers, json_encode($fields, JSON_UNESCAPED_UNICODE));
    }

    // Sends Push's toast notification for Windows Phone 8 users
    public function WP($data, $uri) {
        $delay = 2;
        $msg =  "<?xml version=\"1.0\" encoding=\"utf-8\"?>" .
            "<wp:Notification xmlns:wp=\"WPNotification\">" .
            "<wp:Toast>" .
            "<wp:Text1>".htmlspecialchars($data['mtitle'])."</wp:Text1>" .
            "<wp:Text2>".htmlspecialchars($data['mdesc'])."</wp:Text2>" .
            "</wp:Toast>" .
            "</wp:Notification>";

        $sendedheaders =  array(
            'Content-Type: text/xml',
            'Accept: application/*',
            'X-WindowsPhone-Target: toast',
            "X-NotificationClass: $delay"
        );

        $response = $this->useCurl($uri, $sendedheaders, $msg);

        $result = array();
        foreach(explode("\n", $response) as $line) {
            $tab = explode(":", $line, 2);
            if (count($tab) == 2)
                $result[$tab[0]] = trim($tab[1]);
        }

        return $result;
    }

    // Sends Push notification for iOS users
    public function iOS($data, $devicetoken) {

        $deviceToken = $devicetoken;

        $ctx = stream_context_create();
        // ck.pem is your certificate file
        stream_context_set_option($ctx, 'ssl', 'local_cert', 'ck.pem');
        stream_context_set_option($ctx, 'ssl', 'passphrase', self::$passphrase);

        // Open a connection to the APNS server
        $fp = stream_socket_client(
            'ssl://gateway.sandbox.push.apple.com:2195', $err,
            $errstr, 60, STREAM_CLIENT_CONNECT|STREAM_CLIENT_PERSISTENT, $ctx);

        if (!$fp)
            exit("Failed to connect: $err $errstr" . PHP_EOL);

        // Create the payload body
        $body['aps'] = array(
            'alert' => array(
                'title' => $data['mtitle'],
                'body' => $data['mdesc'],
            ),
            'sound' => 'default'
        );

        // Encode the payload as JSON
        $payload = json_encode($body);

        // Build the binary notification
        $msg = chr(0) . pack('n', 32) . pack('H*', $deviceToken) . pack('n', strlen($payload)) . $payload;

        // Send it to the server
        $result = fwrite($fp, $msg, strlen($msg));

        // Close the connection to the server
        fclose($fp);

        if (!$result)
            return 'Message not delivered' . PHP_EOL;
        else
            return 'Message successfully delivered' . PHP_EOL;

    }

    // Curl
    private static function useCurl($url, $headers, $fields = null) {
        // Open connection
        $ch = curl_init();

        if ($url) {
            // Set the url, number of POST vars, POST data
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            // Disabling SSL Certificate support temporarly
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            if ($fields) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
            }

            // Execute post
            $result = curl_exec($ch);
            if ($result === FALSE) {
                die('Curl failed: ' . curl_error($ch));
            }

            // Close connection
            curl_close($ch);

            return $result;
        }
    }





    public function sendNotificationsDeleteTesterttt() {
        Log::info("LLEGO A SEND NOTIFICATIONS");
        try {
            $msg_payload = [
                'mtitle' => "borrar mensaje",
                'mdesc' => "borrar mensaje de chat",
                'data' => [
                    'chatId' => 3,
                    'messId' => 2,
                    'tipoNotificacion' => 'PNChatMessDeleteNotificacion',
                ]
            ];

            $theNot = Notification::create($msg_payload['mtitle'], $msg_payload['mdesc']);

            $message = CloudMessage::withTarget('token', 'eNSA2T1qeECFmrMqZ-Nb8Y:APA91bFNB3jjN-ImBg6VPuXzuA3TV0W2fU1EsCageWjwk-kWtZ2WR1SVa0WnONDmbPqUwI8YhK56U7CJx5GIrphLOlG5Mex5eOY8ssNAUSvDimPGqkLnt0M')
                ->withNotification($theNot)
                ->withData($msg_payload['data']);

            $response = $this->messaging->send($message);

        } catch (\Exception $e) {
            Log::error($e->getMessage());
        }

        return true;
    }



    








public function sendNotificationsDeleteTester()
{
    Log::info("🚀 Enviando notificación `data-only` a iOS con trigger nativo");

    try {
        $msg_payload = [
            'chatId' => '3',
            'messId' => '2',
            'tipoNotificacion' => 'ChatMessDeleteNotificacion',
        ];

        $message = CloudMessage::fromArray([
            'token' => 'eNSA2T1qeECFmrMqZ-Nb8Y:APA91bFNB3jjN-ImBg6VPuXzuA3TV0W2fU1EsCageWjwk-kWtZ2WR1SVa0WnONDmbPqUwI8YhK56U7CJx5GIrphLOlG5Mex5eOY8ssNAUSvDimPGqkLnt0M',
            'data' => $msg_payload,
            'apns' => [
                'headers' => [
                    'apns-priority' => '5', // 🔇 Background priority
                ],
                'payload' => [
                    'aps' => [
                        'content-available' => 1,
                    ],
                ],
            ],
            'android' => [
                'priority' => 'high',
            ],
        ]);

        $this->messaging->send($message);

        Log::info("✅ Notificación `data-only` enviada correctamente al token");
    } catch (\Exception $e) {
        Log::error("❌ Error al enviar notificación silenciosa: " . $e->getMessage());
    }
}


public function sendNotificationsDeleteTypeChat($users,$chatId, $chatMessId, $typeNotification)
{
    Log::info("🚀 Enviando notificación `data-only` a iOS con trigger nativo");
    foreach($users as $user) {
      

        try {
            $msg_payload = [
                'chatId' => $chatId,
                'messId' => $chatMessId,
                'tipoNotificacion' => $typeNotification,
            ];

            $message = CloudMessage::fromArray([
                'token' => $user->registerToken,//'eNSA2T1qeECFmrMqZ-Nb8Y:APA91bFNB3jjN-ImBg6VPuXzuA3TV0W2fU1EsCageWjwk-kWtZ2WR1SVa0WnONDmbPqUwI8YhK56U7CJx5GIrphLOlG5Mex5eOY8ssNAUSvDimPGqkLnt0M',
                'data' => $msg_payload,
                'apns' => [
                    'headers' => [
                        'apns-priority' => '5', // 🔇 Background priority
                    ],
                    'payload' => [
                        'aps' => [
                            'content-available' => 1,
                        ],
                    ],
                ],
                'android' => [
                    'priority' => 'high',
                ],
            ]);

            $this->messaging->send($message);

            Log::info("✅ Notificación `data-only` enviada correctamente al token");
        } catch (\Exception $e) {
            Log::error("❌ Error al enviar notificación silenciosa: " . $e->getMessage());
        }
    }
}


}
