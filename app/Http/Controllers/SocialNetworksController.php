<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\SocialNetwork;
//use App\Models\JobImage;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use Illuminate\Support\Facades\Log;

class SocialNetworksController extends Controller
{


    public function obtainUserNetworks(Request $request){
        
      
        Log::info(Auth::id());
        $userSocials=SocialNetwork::where('user_id', Auth::id())->get();
        $instagram=SocialNetwork::where('user_id', Auth::id())->where('type_network',1)->first();
        $twitter=SocialNetwork::where('user_id', Auth::id())->where('type_network',2)->first();
        $facebook=SocialNetwork::where('user_id', Auth::id())->where('type_network',3)->first();

        $instagramValue="";
        $twitterValue="";
        $facebookValue="";

        if($instagram!=null){
            $instagramValue=$instagram->value;
            
        }

        if($twitter!=null){
            $twitterValue=$twitter->value;
        }

        if($facebook!=null){
            $facebookValue=$facebook->value;
        }
        
        
        $resultado = array(
            'userSocials'=>$userSocials,
            'instagramValue' => $instagramValue,
            'twitterValue'=>$twitterValue,
            'facebookValue'=>$facebookValue
        );

        return $resultado;
    }

    public function obtainOtherUserNetworks(Request $request){
        
      
        Log::info(Auth::id());
        $userSocials=SocialNetwork::where('user_id', $request->userId)->get();
        $instagram=SocialNetwork::where('user_id', $request->userId)->where('type_network',1)->first();
        $twitter=SocialNetwork::where('user_id', $request->userId)->where('type_network',2)->first();
        $facebook=SocialNetwork::where('user_id',$request->userId)->where('type_network',3)->first();

        $instagramValue="";
        $twitterValue="";
        $facebookValue="";

        if($instagram!=null){
            $instagramValue=$instagram->value;
            
        }

        if($twitter!=null){
            $twitterValue=$twitter->value;
        }

        if($facebook!=null){
            $facebookValue=$facebook->value;
        }
        
        
        $resultado = array(
            'userSocials'=>$userSocials,
            'instagramValue' => $instagramValue,
            'twitterValue'=>$twitterValue,
            'facebookValue'=>$facebookValue
        );

        return $resultado;
    }



    public function updateNetworks(Request $request){

        $otros = SocialNetwork::where('user_id', Auth::id())->get();
        foreach ($otros as $otro) {
            $otro->delete();
        }

        Log::info(">>>>>>>>");
        $userSocials = $request->userSocials; // Extrae el array de userSocials desde la solicitud
        Log::info($userSocials);
        // Verifica si userSocials es un array y tiene elementos
        if (is_array($userSocials) && !empty($userSocials)) {
            foreach ($userSocials as $social) {
                Log::info($social);
                // Verifica si el elemento tiene las claves 'value' y 'type_network'
                if (isset($social['value']) && isset($social['type_network']) && isset($social['additionalValue']) ) {
                    Log::info($social['value']);
                    Log::info($social['type_network']);
                    Log::info($social['additionalValue']);
                    // Muestra 'value' y 'type_network'
                    //echo 'Value: ' . $social['value'] . ' - Type Network: ' . $social['type_network'] . '<br>';
                } 
                if($social['value']!=null){
                    if (trim($social['value']) !== '' && $social['type_network']!=0  && trim($social['additionalValue']) !== '') {
                        SocialNetwork::create([
                            'user_id' => Auth::id(),
                            'value' => trim($social['value']),
                            'type_network' => $social['type_network'],
                            'name' => $social['additionalValue'],
                        ]);
                    }
                }

            }
        } else {
            Log::info('No se encontraron redes sociales.');
        }

        

        /*

        if($request->instagramCount!=null){
            if (trim($request->instagramCount) !== '') {
                SocialNetwork::create([
                    'user_id' => Auth::id(),
                    'value' => $request->instagramCount,
                    'type_network' => 1,
                ]);
            }
        }

        if($request->twitterCount!=null){
            if (trim($request->twitterCount) !== '') {
                SocialNetwork::create([
                    'user_id' => Auth::id(),
                    'value' => $request->twitterCount,
                    'type_network' => 2,
                ]);
            }
        }
        

        if($request->facebookCount!=null){
            if (trim($request->facebookCount) !== '') {
                SocialNetwork::create([
                    'user_id' => Auth::id(),
                    'value' => $request->facebookCount,
                    'type_network' => 3,
                ]);
            }
        }*/


        return 1;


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
