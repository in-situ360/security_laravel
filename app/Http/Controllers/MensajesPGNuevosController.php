<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PGMensajesNuevos;
use App\Models\MensajesPGChat;
use Carbon\Carbon;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MensajesPGNuevosController extends Controller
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
       


        $todo=PGMensajesNuevos::all();
       // Log::info($todo);
        $borrado=PGMensajesNuevos::where('user_id',\Auth::id())->where('pg_chat_id',$id)->delete();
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

        $consulta=PGMensajesNuevos::query()->where('user_id',\Auth::id())->where('pg_chat_id',$request->idChat);
        $mn=$consulta->pluck('mensaje_id');
        //$mn=MensajesNuevos::where('user_id',\Auth::id())->where('chat_id',$request->idChat)->pluck('mensaje_id');

        $men=MensajesPGChat::whereIn('id',$mn)->get();

        foreach($men as $mensaje) {
            if($mensaje->user_id != \Auth::id()) {
                $user=User::where('id', $mensaje->user_id)->first();
                $mensaje->avatar = $user->avatar;

            }
            if($mensaje->imagen){
               // $mensaje->imagen= "data:image/jpeg;base64,".base64_encode(Storage::disk('local')->get($mensaje->imagen));
            }
        }

        //$consulta->delete();DESCOMENTAR
        return response() -> json($men, 200, ['Content-type'=> 'application/json; charset=utf-8'], JSON_UNESCAPED_UNICODE);
        //return $men;
        
    }


    public function hasProjectPendingMessages(Request $request){

        
        $projectId = $request->input('project_id');

        // Obtener todos los pg_chats que pertenezcan a ese proyecto
        $pgChatIds = DB::table('pg_chats')
            ->where('project_id', $projectId)
            ->pluck('id')
            ->toArray();

        // Contar los mensajes nuevos en esos chats que sean para el usuario actual
        $pgCount = DB::table('pg_mensajes_nuevos')
            ->where('user_id', \Auth::id())
            ->whereIn('pg_chat_id', $pgChatIds)
            ->count();

        // Obtener todos los pn_chats que pertenecen a ese proyecto
        $pnChatIds = DB::table('pn_chats')
            ->where('project_id', $projectId)
            ->pluck('id')
            ->toArray();

        // Contar los mensajes nuevos en pn_chats para el usuario actual
        $pnCount = DB::table('pn_mensajes_nuevos')
            ->where('user_id', \Auth::id())
            ->whereIn('pn_chat_id', $pnChatIds)
            ->count();

        return response()->json([
            'pendingMessagesPg' => $pgCount,
            'pendingMessagesPn' => $pnCount
        ]);


    }
}
