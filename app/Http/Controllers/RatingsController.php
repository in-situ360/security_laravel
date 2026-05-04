<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Rating;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Http\Controllers\TranslationsController; 
use App\Http\Controllers\Api\NotificationsNuevasController;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Jobs\TranslateRatingJob;
use App\Jobs\SendTranslatedRatingNotificationJob;


class RatingsController extends Controller
{

    public function obtainUserRatings(Request $request)
{
    Log::info($request);

    $userValoredId = -1;

    $usuario=User::where('id',Auth::id())->first();

    $theSame=false;
    if(Auth::id()==$request->userValoredId){
        $theSame=true;
    }

    if ($request->userValoredId == -1) {
        $userValoredId = Auth::id();
        Log::info(Auth::id());
    } else {
        $userValoredId = $request->userValoredId;
    }

    // Inicializamos la consulta
    $valoraciones = Rating::query()
        ->where('user_valored_id', $userValoredId)
        ->whereNotIn('id', $request->ratingsIds);

    if (in_array('btn3', $request->selectedOptions)) {
        // Ordenar por el campo punctuation de mayor a menor
        $valoraciones = $valoraciones->orderBy('punctuation', 'desc');
     }

     if (in_array('btn4', $request->selectedOptions)) {
        // Ordenar por el campo punctuation de mayor a menor
        $valoraciones = $valoraciones->orderBy('punctuation', 'asc');
     }

    // Verificamos la opción seleccionada para definir el orden
    if (in_array('btn1', $request->selectedOptions)) {
        // Ordenar por fecha de inserción más reciente (asumiendo id como referencia)
        $valoraciones = $valoraciones->orderBy('id', 'desc');
    } elseif (in_array('btn2', $request->selectedOptions)) {
        // Ordenar por fecha de inserción más antigua
        $valoraciones = $valoraciones->orderBy('id', 'asc');
    }
    
    

    // Aplicar límite y obtener resultados
    $valoracionesIds = $valoraciones->limit(4)->pluck('id');
    $valoraciones = $valoraciones->limit(4)->get();

    $usuario=User::where('id',Auth::id())->first();

    if($usuario->languaje!='en'){
        $translationsController = new TranslationsController();

        foreach ($valoraciones as $valoracion) {

            $translation = $translationsController->obtainTranslateRating($valoracion, $usuario->languaje);
            if (!empty($translation)) {
                $valoracion->comment=$translation['comment'];
            }
            $translation = $translationsController->traduccionProffesion($valoracion->user_id,$usuario->languaje);
            if (!empty($translation)) {
                $valoracion->trasnProffesion=$translation['proffesion'];
            }
        }
    }




    // Resultado final
    $resultado = array(
        'ratings' => $valoraciones,
        'ratingsIds' => $valoracionesIds,
        'miSub' =>$usuario->sub_id,
        'theSame'=>$theSame,
    );

    return $resultado;
}


    public function sendRating(Request $request){
        //Log::info("DATOS SENDRATING:");
        //Log::info($request->message);
        //Log::info($request->userValoredId);
        //Log::info($request->ratingValue);
        //Log::info(Auth::id());
        //Log::info("----------------------------------------");

        Rating::where('user_id', Auth::id())
        ->where('user_valored_id', $request->userValoredId)
        ->delete();

        $rating = Rating::create([
            'user_id' => Auth::id(), // Usuario que realiza la valoración
            'user_valored_id' => $request->userValoredId, // Usuario valorado
            'comment' => $request->message, // Comentario
            'punctuation' => $request->ratingValue, // Puntuación
        ]);

        $rating->save();


        //Actualizo la valoracion general del usuario 
        
        $ratings = Rating::where('user_valored_id', $request->userValoredId)->get();
        
        $totalRatings = $ratings->count();
        $averageRating = $ratings->avg('punctuation');
        $averageRating = number_format($averageRating, 1);

       // Log::info("Total de valoraciones: " . $totalRatings);
       // Log::info("Punt. media: " . $averageRating);

        $user=User::where('id',$request->userValoredId)->first();
        $user->countRatings=$totalRatings;
        $user->averageRating=$averageRating;
        $user->save();


        //Traduzco 
        $translationsController = new TranslationsController();
        if($request->language_code!='en'){   
            $translation = $translationsController->createUserRatingInstant($rating, $request->language_code);
            //$translation = $translationsController->createUserRating($rating, $request->language_code);
            TranslateRatingJob::dispatch($rating, $request->language_code)->onQueue('translations');
        }
        //TranslateRatingJob::dispatch($rating, $request->language_code)->onQueue('translations');
        $usuarioValorando=User::where('id',Auth::id())->first();
        
        $nuevaNotificacion=Notification::create([
            "title" => 'You have a new rating',
            "user_id"=>$request->userValoredId,
            "description" => $usuarioValorando->name.' has written you a new rating',
            "data" => json_encode([
                [
                "user_valored_id" => (string) $request->userValoredId,
                "user_valored_name" => (string) $user->name,
                "user_valoring_id"=>(string) Auth::id(),
                "tipoNotificacion" => 'RatingSentNotificacion',
                ]
            ])
        ]);
        /*
        //TRADUCCION ---------------------------------------------
        $prefijoLenguaje=User::where('id',$request->userValoredId)->first();
        $translationsController = new TranslationsController();
        $translation = $translationsController->createNotification($nuevaNotificacion,'en',$prefijoLenguaje->languaje);
        
        $msg_payload = array(
            'mtitle' => $translation['title'],//$user->name,//ESTO ESTABA ANTES DE LA TRADUCCION
            'mdesc' => $translation['description'],
            'user_valored_name' => (string) $user->name,
            'data' => [
                'user_valored_id' => (string) $request->userValoredId,
                'user_valoring_id'=>(string) Auth::id(),
                "user_valored_name" => (string) $user->name,
                'tipoNotificacion' => 'RatingSentNotificacion',
            ]
        );

        $usuarios = DB::table('app_tokens')->where('id_usuario', '=', $request->userValoredId)->get();     
        if(collect($usuarios)->isNotEmpty()){
            $nc=new NotificationsNuevasController();
            $nc->sendRatingNotification($request->userValoredId,$msg_payload);
            $response ='response';
           
        } */

        SendTranslatedRatingNotificationJob::dispatch(
            $nuevaNotificacion,
            $request->userValoredId,
            $user->name,
            Auth::id()
        )->onQueue('notifications');
        return $rating;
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
