<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Languaje;
//use App\Models\JobImage;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use Illuminate\Support\Facades\Log;
use App\Jobs\TranslateLanguageJob;

class LanguajesController extends Controller
{


    public function obtainUserLanguajes(Request $request){
        
       
        Log::info(Auth::id());

        $ls=Languaje::where('user_id', Auth::id())->get();

        if($request->language_code!='en'){
            $translationsController = new TranslationsController();

            

            foreach ($ls as $otherLang) {

                $translation = $translationsController->obtainTranslateLanguaje($otherLang, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        if (isset($translation['value'])) {
                            $otherLang->value = $translation['value'];
                        }
            
                        
                    }
            }
            
        }

        Log::info($ls);
        return $ls;
    }

    public function obtainOtherUserLanguajes(Request $request){
        
       
        Log::info(Auth::id());
        $ls=Languaje::where('user_id', $request->userId)->get();
        
        if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            foreach ($ls as $otherLang) {
                $translation = $translationsController->obtainTranslateLanguaje($otherLang, $request->language_code);
                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        if (isset($translation['value'])) {
                            $otherLang->value = $translation['value'];
                        }
                    }
            }
            
        }
        Log::info($ls);
        return $ls;
    }



    public function obtainAllUserLanguajes(Request $request){
        
       
        

       $othersLangs=null;
        if($request->language_code!='en'){
            $translationsController = new TranslationsController();

            $othersLangs=Languaje::where('user_id', Auth::id())->get();

            foreach ($othersLangs as $othersLang) {

                $translation = $translationsController->obtainTranslateLanguaje($othersLang, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        if (isset($translation['value'])) {
                            $othersLang->value = $translation['value'];
                        }
            
                        
                    }
            }
            $othersLangs = $othersLangs->pluck('value')->toArray();
        }
        else{
            $othersLangs=Languaje::where('user_id', Auth::id())->pluck('value')->toArray();



        }
        
        

        $resultado = array(
           
            'othersLangs' => $othersLangs
        );

        return $resultado;
    }



    public function updateLanguajes(Request $request){
        
        Log::info($request);

        

        
        $otros = Languaje::where('user_id', Auth::id())->get();
        foreach ($otros as $otro) {
            $otro->delete();
        }



        // Crear nuevas ubicaciones para cada valor en el array 'others'
        if ($request->others && is_array($request->others)) {
            foreach ($request->others as $otherL) {
                if (trim($otherL) !== '') {
                    $nuevoLenguaje=Languaje::create([
                        'user_id' => Auth::id(),
                        'value' => $otherL,
                        
                    ]);

                    $nuevoLenguaje->save();
                    $translationsController = new TranslationsController();
                    if($request->language_code!='en'){
                        $translations = $translationsController->createLanguajeInstant($nuevoLenguaje,$request->language_code);
                    }
                    //$translations = $translationsController->createLanguaje($nuevoLenguaje,$request->language_code);
                    TranslateLanguageJob::dispatch($nuevoLenguaje, $request->language_code)->onQueue('translations');

                }
            }

        }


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
