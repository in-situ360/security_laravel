<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Location;
//use App\Models\JobImage;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use Illuminate\Support\Facades\Log;
use App\Jobs\TranslateLocationJob;
use App\Jobs\TranslateUpdateLocationJob;

class LocationsController extends Controller
{


    public function obtainUserLocations(Request $request){
        
        Log::info('llego a localizaciones');
        Log::info(Auth::id());

        $actuallocation=Location::where('user_id', Auth::id())->where('actual',1)->first();

        $locations=Location::where('user_id', Auth::id())->where('actual',0)->get();

        


        if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            if($actuallocation!=null){
                $actutranslation=$translationsController->obtainTranslateLocation($actuallocation, $request->language_code);
               // Log::info("actualresult: ".$actutranslation['value']);
                
                $actuallocation->value=$actutranslation['value'];
                
            }

            foreach ($locations as $location) {

                $translation = $translationsController->obtainTranslateLocation($location, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        if (isset($translation['value'])) {
                            $location->value = $translation['value'];
                        }
            
                        
                    }
                }
        }

        Log::info($locations);
        $resultado = array(
            'locations' => $locations,
            'actual' => $actuallocation,
        );
        return $resultado;
    }


    public function obtainOtherUserLocations(Request $request){
        
     


        
        $actual=Location::where('user_id', $request->userId)->where('actual',1)->first();

        if($actual!=null){

            if($request->language_code!='en'){
                $translationsController = new TranslationsController();
                $translation = $translationsController->obtainTranslateLocation($actual, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        if (isset($translation['value'])) {
                            $actual->value = $translation['value'];
                        }
                       
                        
                    }
            }
            
        }

        $locations=null;
        if($request->language_code!='en'){
            $translationsController = new TranslationsController();

            $locations = Location::where('user_id', $request->userId)->where('actual', 0)->get();

            foreach ($locations as $location) {

                $translation = $translationsController->obtainTranslateLocation($location, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        if (isset($translation['value'])) {
                            $location->value = $translation['value'];
                        }
            
                        
                    }
            }
            //$locations = $locations->pluck('value')->toArray();
        }
        else{
            $locations=Location::where('user_id', $request->userId)->where('actual',0)->get();



        }
        
        

        $resultado = array(
            'actualLoc' => $actual,
            'othersLocs' => $locations
        );

        return $resultado;
    


    }

    public function obtainAllUserLocations(Request $request){
        
       
        $actualValue="";
        $actualLat="";
        $actualLng="";
        $actual=Location::where('user_id', Auth::id())->where('actual',1)->first();
        Log::info($actual);

        if($actual!=null){

            if($request->language_code!='en'){
                $translationsController = new TranslationsController();
                $translation = $translationsController->obtainTranslateLocation($actual, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        if (isset($translation['value'])) {
                            $actual->value = $translation['value'];
                        }
                        $actualValue=$actual->value;
                        
                    }
            }
            else{

                $actualValue=$actual->value;
                $actualLat=$actual->lat;
                $actualLng=$actual->lng;
            }
        }

        //$locations=Location::where('user_id', Auth::id())->where('actual',0)->pluck('value')->toArray();
        $locations=null;
        if($request->language_code!='en'){
            $translationsController = new TranslationsController();

            $locations = Location::where('user_id', Auth::id())->where('actual', 0)->get();

            foreach ($locations as $location) {

                $translation = $translationsController->obtainTranslateLocation($location, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        if (isset($translation['value'])) {
                            $location->value = $translation['value'];
                        }
            
                        
                    }
            }
            $locations = $locations->pluck('value')->toArray();
        }
        else{
            $locations=Location::where('user_id', Auth::id())->where('actual',0)->pluck('value')->toArray();



        }
        
        

        $resultado = array(
            'actualLoc' => $actualValue,
            'othersLocs' => $locations,
            'actualLat' => $actualLat,
            'actualLng' => $actualLng,
        );

        return $resultado;
    }


    public function updateLocations(Request $request){
        Log::info("ACTUALIZAR LOCALIZACIONES");
        Log::info($request);

        $actual=Location::where('user_id', Auth::id())->where('actual',1)->first();

        if($request->actual && trim($request->actual) !== ''){

            if($actual!=null){
                $actual->value=$request->actual;
                $actual->lat = is_numeric($request->lat) ? floatval($request->lat) : null;
                $actual->lng = is_numeric($request->lng) ? floatval($request->lng) : null;
                $actual->save();
                $translationsController = new TranslationsController();
                if($request->language_code!='en'){
                    $translations = $translationsController->updateLocationInstant($actual,$request->language_code);
                }
                //$translations = $translationsController->updateLocation($actual,$request->language_code);
                TranslateUpdateLocationJob::dispatch($actual, $request->language_code)->onQueue('translations');
            }
            else{

                $actual=Location::create([
                    'user_id' => Auth::id(),
                    'value' => $request->actual,
                    'lat' => is_numeric($request->lat) ? floatval($request->lat) : null,
                    'lng' => is_numeric($request->lng) ? floatval($request->lng) : null,
                    'actual' => 1, 
                ]);

                $actual->save();

                $translationsController = new TranslationsController();
                if($request->language_code!='en'){
                    $translations = $translationsController->createLocationInstant($actual,$request->language_code);
                }

                //$translations = $translationsController->createLocation($actual,$request->language_code);
                TranslateLocationJob::dispatch($actual, $request->language_code)->onQueue('translations');
                Log::info($actual);



            }

        }

        
        $otros = Location::where('user_id', Auth::id())->where('actual',0)->get();
        foreach ($otros as $otro) {
            $otro->delete();
        }



        // Crear nuevas ubicaciones para cada valor en el array 'others'
        if ($request->others && is_array($request->others)) {
            foreach ($request->others as $otherLocation) {
                if (trim($otherLocation) !== '') {
                    $newLoc=Location::create([
                        'user_id' => Auth::id(),
                        'value' => $otherLocation,
                        'actual' => 0, // Indicador de que no es la ubicación actual
                    ]);

                    $newLoc->save();




                    //traducir 
                   /* $translationsController = new TranslationsController();
                    $translations = $translationsController->createLocation($newLoc,$request->language_code);*/

                    $translationsController = new TranslationsController();
                    if($request->language_code!='en'){
                        $translations = $translationsController->createLocationInstant($newLoc,$request->language_code);
                    }

                    //$translations = $translationsController->createLocation($actual,$request->language_code);
                    TranslateLocationJob::dispatch($newLoc, $request->language_code)->onQueue('translations');
               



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
