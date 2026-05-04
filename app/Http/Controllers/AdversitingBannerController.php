<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;

use Illuminate\Support\Facades\File;
use \Illuminate\Support\Str;
use App\Models\User;
use App\Models\AdversitingBanner;
use App\Models\HomeAdversitingBanner;

class AdversitingBannerController extends Controller
{


    public function obtainBanner(){
        $banners = HomeAdversitingBanner::all();
        // Obtener un banner aleatorio
        $bannerElegido = $banners->random();
        return $bannerElegido;
        
    }

    public function obtainBannerByCategory(Request $request){
        /*where('type_category_id',$request->selectedKey)
        $banners = AdversitingBanner::all();
        // Obtener un banner aleatorio
        $bannerElegido = $banners->random();
        return $bannerElegido;
        */


        $banners = AdversitingBanner::where('type_category_id', $request->selectedKey)->get();

        // Verificar si hay banners disponibles
        if ($banners->isEmpty()) {
            return null;
        }

        // Elegir uno al azar
        $bannerElegido = $banners->random();
        return $bannerElegido;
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
