<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\SocialNetwork;
use App\Models\WebLink;
use App\Models\TranslateWebLink;
use App\Http\Controllers\TranslationsController; 
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use Illuminate\Support\Facades\Log;

class WebLinkController extends Controller
{



    public function obtainUserWebLinks(Request $request){
        Log::info(Auth::id());
        $userWebLinks=WebLink::where('user_id', Auth::id())->get();
        if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            foreach ($userWebLinks as $userWebLink) {
                $translation = $translationsController->obtainTranslateWebLink($userWebLink, $request->language_code);
                if (!empty($translation)) {
                    // Asignar la traducción de nombre si existe
                    if (isset($translation['value'])) {
                        $location->value = $translation['value'];
                    }      
                }
            }
        }
        $resultado = array(
            'userWebLinks'=>$userWebLinks,
        );
        return $resultado;
    }

    public function obtainOtherUserWebLinks(Request $request){
        Log::info(Auth::id());
        $userWebLinks=WebLink::where('user_id', $request->userId)->get();
        if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            foreach ($userWebLinks as $userWebLink) {
                $translation = $translationsController->obtainTranslateWebLink($userWebLink, $request->language_code);
                if (!empty($translation)) {
                    // Asignar la traducción de nombre si existe
                    if (isset($translation['value'])) {
                        $location->value = $translation['value'];
                    }      
                }
            }
        }
        $resultado = array(
            'userWebLinks'=>$userWebLinks,
        );
        return $resultado;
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
