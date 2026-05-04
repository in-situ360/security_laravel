<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\UserLabel;
//use App\Models\JobImage;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use Illuminate\Support\Facades\Log;
use App\Models\TranslateUserLabel;

class UserLabelsController extends Controller
{


    public function obtainUserLabels(Request $request){
        
       
        Log::info(Auth::id());
        Log::info($request->all());
        Log::info("<><");
        
        
        $uls=UserLabel::where('user_id', $request->userId)->get();

        if($request->language_code!='en'){
            $translationsController = new TranslationsController();

            foreach ($uls as $ul) {

                $translation = $translationsController->obtainTranslateUserLabel($ul, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        $ul->value = $translation['value'];
  
                    }
                }
        }
        
        return $uls;
    }


    public function obtainCreatorUserLabels(Request $request){
        
       
        Log::info($request);
        
        
        $uls=UserLabel::where('user_id', $request->userId)->get();

        Log::info($uls);

       /* if($request->language_code!='en'){
            $translationsController = new TranslationsController();

            foreach ($uls as $ul) {

                $translation = $translationsController->obtainTranslateUserLabel($ul, $request->language_code);

                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        $ul->value = $translation['value'];
  
                    }
                }
        }*/

        Log::info($uls);
        
        return $uls;
    }

    //FUNCION PARA MOSTRAR TAGS DEL USUARIO:

    public function getMultimediaArchives($vehicleId)
    {
        $multiMedia = UserLabel::where('user_id', $vehicleId)->get();
        
        return view('partials.multimediaArchives', compact('multiMedia'));
    }

    public function eliminarUserlabel(Request $request)
    {
        $ul = UserLabel::where('id', $request->userLabelId)->first();
        $ul->delete();
        return redirect("/intranet/users")->with('message', 'Tag de usuario borrado');
        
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
