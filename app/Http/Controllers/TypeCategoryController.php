<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;
use App\Models\User;
use App\Models\UserLabel;
use App\Models\TypeCategory;
use App\Models\UserTypeCategory;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use Illuminate\Support\Facades\Log;

use Illuminate\Support\Facades\DB;

class TypeCategoryController extends Controller
{


    //FUNCION PARA MOSTRAR TAGS DEL USUARIO:

    public function getUserCategories($userId)
    {
        $multiMedia = UserLabel::where('user_id', $userId)->get();

        $catList = DB::table('user_type_categories')
            ->join('type_categories', 'user_type_categories.type_category_id', '=', 'type_categories.id')
            ->where('user_type_categories.user_id', $userId)
            ->select(
                'user_type_categories.id as user_type_category_id',  // Alias for the ID in user_type_categories
                'user_type_categories.user_id',
                'user_type_categories.type_category_id',
                'type_categories.id as type_category_id',             // Alias for the ID in type_categories
                'type_categories.value'
            )
            ->get();

            Log::info($catList);

        
        return view('partials.categoriesArchives', compact('catList'));
    }

    public function eliminarUserCategory(Request $request)
    {
        Log::info($request);
        Log::info($request->all());
        $utc = UserTypeCategory::where('id', $request->userCategoryId)->first();
        $utc->delete();
        return redirect("/intranet/users")->with('message', 'Asociación con Categoría quitada');
        
    }


    public function getCategoryCounter(Request $request){

        $us=User::where('id',Auth::id())->first();
        $userSub=$us->sub_id;
        

        // Inicializar los contadores a 0
        $fotografiaCount = 0;
        $filmVideoCount = 0;
        $tvCount = 0;
        $musicaCount = 0;
        $eventoFiestaCount = 0;
        $teatroCount = 0;
        $otrosCount = 0;
        $sinCategoriaCount = 0;

    // Realizar las consultas y actualizar los contadores si hay resultados
    if (UserTypeCategory::where('type_category_id', 1)->exists()) {
        $fotografiaCount = UserTypeCategory::where('type_category_id', 1)->count();
    }

    if (UserTypeCategory::where('type_category_id', 2)->exists()) {
        $filmVideoCount = UserTypeCategory::where('type_category_id', 2)->count();
    }

    if (UserTypeCategory::where('type_category_id', 3)->exists()) {
        $tvCount = UserTypeCategory::where('type_category_id', 3)->count();
    }

    if (UserTypeCategory::where('type_category_id', 4)->exists()) {
        $musicaCount = UserTypeCategory::where('type_category_id', 4)->count();
    }

    if (UserTypeCategory::where('type_category_id', 5)->exists()) {
        $eventoFiestaCount = UserTypeCategory::where('type_category_id', 5)->count();
    }

    if (UserTypeCategory::where('type_category_id', 6)->exists()) {
        $teatroCount = UserTypeCategory::where('type_category_id', 6)->count();
    }

    if (UserTypeCategory::where('type_category_id', 7)->exists()) {
        $otrosCount = UserTypeCategory::where('type_category_id', 7)->count();
    }

    if (UserTypeCategory::where('type_category_id', 8)->exists()) {
        $sinCategoriaCount = UserTypeCategory::where('type_category_id', 8)->count();
    }

    // Armar el resultado con los contadores actualizados
    $resultado = array(
        'fotografiaCount' => $fotografiaCount,
        'filmVideoCount' => $filmVideoCount,
        'tvCount' => $tvCount,
        'musicaCount' => $musicaCount,
        'eventoFiestaCount' => $eventoFiestaCount,
        'teatroCount' => $teatroCount,
        'otrosCount' => $otrosCount,
        'sinCategoriaCount' => $sinCategoriaCount,
        'userSub' => $userSub,
        'project_credits' =>$us->project_credits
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
