<?php

namespace App\Http\Controllers;

use App\Models\MensajesNuevos;
use Illuminate\Http\Request;

use Carbon\Carbon;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class MensajesNuevosController extends Controller
{
    public function index(){
    }

    public function store(Request $request){
    }

    public function show(){
    }

    public function update(Request $request){
    }

    public function destroy($id){
        /* $borrado=MensajesNuevos::where('user_id',\Auth::id())->where('chat_id',$id)->delete();
        if($borrado) {
            return response()->json([
                'message' => 'Mensajes vistos'], 201);
        } else {
            return response()->json([
                'message' => 'Error al ver mensajes'], 500);
        }*/


        $todo=MensajesNuevos::all();
       // Log::info($todo);
        $borrado=MensajesNuevos::where('user_id',\Auth::id())->where('chat_id',$id)->delete();
       // Log::info($borrado);
        if($borrado) {
            return response()->json([
                'message' => 'Mensajes vistos'], 201);
        } else {
            return response()->json([
                'message' => 'Error al ver mensajes'], 500);
        }
    }


    public function obtenerMensajesNuevos(Request $request){

        $consulta=MensajesNuevos::query()->where('user_id',\Auth::id())->where('chat_id',$request->idChat);
        $mn=$consulta->pluck('mensaje_id');
        //$mn=MensajesNuevos::where('user_id',\Auth::id())->where('chat_id',$request->idChat)->pluck('mensaje_id');

        $men=MensajesChat::whereIn('id',$mn)->get();

        foreach($men as $mensaje) {
            if($mensaje->user_id != \Auth::id()) {
                $user=User::where('id', $mensaje->user_id)->first();
                $mensaje->avatar = $user->avatar;

            }
            if($mensaje->imagen){
                //$mensaje->imagen= "data:image/jpeg;base64,".base64_encode(Storage::disk('local')->get($mensaje->imagen));
            }
        }

        $consulta->delete();
        return response() -> json($men, 200, ['Content-type'=> 'application/json; charset=utf-8'], JSON_UNESCAPED_UNICODE);
        //return $men;
        
    }
}
