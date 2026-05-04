<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\User;
use App\Models\Folder;
use App\Models\Project;
use App\Models\UserProject;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Http\Controllers\Controller;
use \Illuminate\Support\Str;
use App\Models\FrequentlyQuestion;
use App\Models\TypeCategory;
use App\Models\UserTypeCategory;
use App\Models\FolderArchive;
use App\Models\NotificationPermission;
use Illuminate\Support\Facades\DB;
use App\Models\Notification;
use App\Http\Controllers\TranslationsController; 
use App\Models\TranslateFolderArchive;
use App\Models\TranslateFolder;


use App\Http\Controllers\Api\NotificationsNuevasController;

use Illuminate\Support\Facades\Response;

use Illuminate\Support\Facades\File;



class FrequentlyQuestionsController extends Controller
{


    public function obtainFrequentlyQuestions(Request $request){

        $frequentlyQuestions=FrequentlyQuestion::get();


        if($request->language_code!='en'){
            $translationsController = new TranslationsController();

            foreach ($frequentlyQuestions as $frequentlyQuestion) {

                $translation = $translationsController->obtainTranslateQuestion($frequentlyQuestion, $request->language_code);

                    if (!empty($translation)) {
                        $frequentlyQuestion->question=$translation['question'];
                        $frequentlyQuestion->answer = $translation['answer'];
                    }
                }
        }
        

       
        return $frequentlyQuestions;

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
