<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Job;
//use App\Models\JobImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use Illuminate\Support\Facades\Log;
use App\Models\BlockedUser;
use App\Models\BannedUser;
use App\Models\Reporter;
use Carbon\Carbon;
use App\Http\Controllers\TranslationsController; 

class BlockedUserController extends Controller
{


    public function getTemporalyDeleteUserOfReport($reportId){
        $reporte=Reporter::where('id',$reportId)->first();
        if($reporte!=null){
            //$user=User::where('id',$reporte->user_reported_id)->first();

            //compruebo si ya tiene un banneo
            $baneo=BannedUser::where('user_id',$reporte->user_reported_id)->first();

            if($baneo!=null){

                $resultado = array(
                    'state' => "COINCIDENCE" 
                );
        
                return $resultado;

            }
            else{
                $usuarioChat = BannedUser::create([
                    'user_id' => $reporte->user_reported_id,
                    'banned_date' => Carbon::now()->toDateString()
                ]);

                $resultado = array(
                    'state' => "USERBANNED" 
                );
                return $resultado;
            }
        }

    }

    public function geRemoveUserOfReport($reportId){

        $reporte=Reporter::where('id',$reportId)->first();
        if($reporte!=null){
            $user=User::where('id',$reporte->user_reported_id)->first();
            $user->delete();
        }


        return true;

    }

    public function obtainBlockedUsers(Request $request){

        Log::info('obtainBlockedUsers');
        
        Log::info($request->all());

        Log::info('>>>>>>>>>>>>>>');
       
      


        $usuarios=[];
        $usuarios = User::query();
       
        $usersBlockeds=BlockedUser::query()->where('user_id',\Auth::id());
        $usersBlockedIds=$usersBlockeds->pluck('user_blocked_id');

         $usuarios=$usuarios->whereIn('id', $usersBlockedIds);
        $usuarios=$usuarios->get();
        if($request->language_code!='en'){
            $translationsController = new TranslationsController();

            foreach ($usuarios as $usuario) {

                if($usuario->proffesion!=null && $usuario->proffesion!=''){
                    $translationsController = new TranslationsController();
                    $translation = $translationsController->obtainTranslateDescription($usuario,$request->language_code);
                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        $usuario->proffesion = $translation['proffesion'];
        
                    }
                }
    
            }
        }
        

       

        return $usuarios;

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
