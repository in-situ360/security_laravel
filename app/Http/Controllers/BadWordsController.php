<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BadWord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use Illuminate\Support\Facades\Log;

class BadWordsController extends Controller
{


    public function badWordsCoincidences($value)
    {
        // Quitar espacios en blanco y convertir el texto a minúsculas
        $normalizedText = strtolower(trim($value));

        // Obtener todas las palabras malsonantes de la base de datos
        $badWords = BadWord::pluck('value')->toArray();

        // Recorrer las palabras malsonantes y buscar coincidencias
        foreach ($badWords as $badWord) {
            // Normalizar cada palabra malsonante (quitar espacios y convertir a minúsculas)
            $normalizedBadWord = strtolower(trim($badWord));

            // Comprobar si hay coincidencia
            if (strpos($normalizedText, $normalizedBadWord) !== false) {
                // Coincidencia encontrada, devolver true
                return true;
            }
        }

        // Si no hay coincidencias, devolver false
        return false;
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
