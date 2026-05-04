<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PNMensajesNuevos;
use App\Models\MensajesPNChat;
use Carbon\Carbon;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class MensajesPNNuevosController extends Controller
{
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
    public function destroy($id){
       


        $todo=PNMensajesNuevos::all();
       // Log::info($todo);
        $borrado=PNMensajesNuevos::where('user_id',\Auth::id())->where('pn_chat_id',$id)->delete();
       // Log::info($borrado);
        if($borrado) {
            return response()->json([
                'message' => 'Mensajes vistos'], 201);
        } else {
            return response()->json([
                'message' => 'Error al ver mensajes'], 500);
        }
    }


    public function obtenerPNMensajesNuevos(Request $request){

        $consulta=PNMensajesNuevos::query()->where('user_id',\Auth::id())->where('pn_chat_id',$request->idChat);
        $mn=$consulta->pluck('mensaje_id');
        //$mn=MensajesNuevos::where('user_id',\Auth::id())->where('chat_id',$request->idChat)->pluck('mensaje_id');

        $men=MensajesPNChat::whereIn('id',$mn)->get();

        foreach($men as $mensaje) {
            if($mensaje->user_id != \Auth::id()) {
                $user=User::where('id', $mensaje->user_id)->first();
                $mensaje->avatar = $user->avatar;

            }
            if($mensaje->imagen){
               // $mensaje->imagen= "data:image/jpeg;base64,".base64_encode(Storage::disk('local')->get($mensaje->imagen));
            }
        }

        $consulta->delete();
        return response() -> json($men, 200, ['Content-type'=> 'application/json; charset=utf-8'], JSON_UNESCAPED_UNICODE);
        //return $men;
        
    }
}
