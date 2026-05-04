<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Sub;
use App\Models\User;
use App\Models\CountrySub;
use App\Http\Controllers\TranslationsController; 


use Stripe\Customer;
use Stripe\Subscription;
use Stripe\Charge;
use Stripe\Stripe;
use App\Http\Controllers\Api\StripeController;
use Illuminate\Support\Facades\DB;

class SubsController extends Controller
{

    public function obtenerDatosSubs(Request $request){
        $lasSubs = Sub::distinct()
            ->get(['id', 'name', 'sub_type']) // Obtener los campos necesarios
            ->mapWithKeys(function ($sub) {
                $subTypeText = $sub->sub_type == 1 ? 'Mensual' : 'Anual';
                return [$sub->id => "{$sub->name} - {$subTypeText}"];
            });

        $data = [
            'lasSubs' => $lasSubs,
        ];

        //Log::info($data);
        return $data;
    }



    public function obtenerSubsParaVentanaEditar(Request $request){
        $countrySub = CountrySub::where('id', $request->reg_sub_id)->first();
        $laSubActual = [];
        $otrasSubs = [];
        if ($countrySub && $countrySub->sub_id) {
            // Obtener la suscripción actual con el tipo de sub
            $laSubActual = Sub::where('id', $countrySub->sub_id)
                ->get(['id', 'name', 'sub_type'])
                ->mapWithKeys(function ($sub) {
                    $subTypeText = $sub->sub_type == 1 ? 'Mensual' : 'Anual';
                    return [$sub->id => "{$sub->name} - {$subTypeText}"];
                });
            // Obtener otras suscripciones con el tipo de sub
            $otrasSubs = Sub::where('id', '!=', $countrySub->sub_id)
                ->get(['id', 'name', 'sub_type'])
                ->mapWithKeys(function ($sub) {
                    $subTypeText = $sub->sub_type == 1 ? 'Mensual' : 'Anual';
                    return [$sub->id => "{$sub->name} - {$subTypeText}"];
                });
        }
        $data = [
            'laSubActual' => $laSubActual,
            'otrasSubs' => $otrasSubs,
        ];
        // Log::info($data);
        return $data;

    }




    public function getDataToChangeSuscriptions(Request $request){
        Log::info($request->all());
        $user = \Auth::user();
        $reg="ES";
        $reg=$request->reg;

        $actualSub=Sub::where('id',$user->sub_id)->first();

        $otherMonthSubs=Sub::query();
        $otherAnSubs=Sub::query();
        $otherMonthSubs=$otherMonthSubs->where('sub_type',1)->orderBy('order_value')->get();
        $otherAnSubs=$otherAnSubs->where('sub_type',2)->orderBy('order_value')->get();
        /*if($user->conuntryActualSub!=$reg){
            $otherMonthSubs=$otherMonthSubs->where('sub_type',1)->get();
            $otherAnSubs=$otherAnSubs->where('sub_type',2)->get();
        }
        else{
            $otherMonthSubs=$otherMonthSubs->where('sub_type',1)->where('id','!=',$user->sub_id)->get();
            $otherAnSubs=$otherAnSubs->where('sub_type',2)->where('id','!=',$user->sub_id)->get();
            
        }*/
        
        if($actualSub && $user->conuntryActualSub!='ES') {
            $actualSub->countrySub = $actualSub->getCountrySubByRegion($user->conuntryActualSub);
        }

        if($user->languaje!='en'){
            $translationsController = new TranslationsController();
            if($actualSub!=null){
                $translation = $translationsController->obtainTranslateSub($actualSub, $user->languaje);
                if (!empty($translation)) {
                    $actualSub->name=$translation['name'];
                    $actualSub->text1=$translation['text1'];
                    $actualSub->text2=$translation['text2'];
                    $actualSub->text3=$translation['text3'];
                    $actualSub->text4=$translation['text4'];
                    $actualSub->text5=$translation['text5'];
                    $actualSub->text6=$translation['text6'];
                    $actualSub->text7=$translation['text7'];           
                }
            }
            
        }

        foreach ($otherMonthSubs as $monthSub) {
            if($reg!='ES') {
                $monthSub->countrySub = $monthSub->getCountrySubByRegion($reg);
                //if($monthSub->countrySub==null && $monthSub->id==$actualSub->id){
                  //  $monthSub->hide = true;
                //}
            }
            if($user->languaje!='en'){
                    $translationsController = new TranslationsController();
                    $translation = $translationsController->obtainTranslateSub($monthSub, $user->languaje);
                    
                    if (!empty($translation)) {
                        $monthSub->name=$translation['name'];
                        $monthSub->text1=$translation['text1'];
                        $monthSub->text2=$translation['text2'];
                        $monthSub->text3=$translation['text3'];
                        $monthSub->text4=$translation['text4'];
                        $monthSub->text5=$translation['text5'];
                        $monthSub->text6=$translation['text6'];
                        $monthSub->text7=$translation['text7'];              
                    }
            }   
        }
        
        foreach ($otherAnSubs as $anSub) {
            if($reg!='ES') {
                $anSub->countrySub = $anSub->getCountrySubByRegion($reg);
                //if($anSub->countrySub==null && $anSub->id==$actualSub->id){
                  //  $anSub->hide = true;
                //}
            }
            //if($reg!='ES') {
              //  $anSub->countrySub = $anSub->getCountrySubByRegion($reg);
            //}
            if($user->languaje!='en'){
                    $translationsController = new TranslationsController();
                    $translation = $translationsController->obtainTranslateSub($anSub, $user->languaje);
                    if (!empty($translation)) {
                        $anSub->name=$translation['name'];
                        $anSub->text1=$translation['text1'];
                        $anSub->text2=$translation['text2'];
                        $anSub->text3=$translation['text3'];
                        $anSub->text4=$translation['text4'];
                        $anSub->text5=$translation['text5'];
                        $anSub->text6=$translation['text6'];
                        $anSub->text7=$translation['text7'];  
                    }
            
            }
        }

        $resultado = array(
            'suscripcionActual' => $actualSub,
            'suscripcionesMensuales' => $otherMonthSubs,
            'suscripcionesAnuales' => $otherAnSubs
        );
        return $resultado;
    }




    public function obtainUserSub()
    {
        return Auth::user()->sub_id;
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
