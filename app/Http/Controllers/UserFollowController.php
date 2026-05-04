<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;


use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

use App\Models\BlockedUser;



use App\Models\User;
use App\Models\FollowedUser;
use App\Models\UserLabel;


use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;


use App\Http\Controllers\Api\NotificationsNuevasController;
use App\Http\Controllers\TranslationsController; 



class UserFollowController extends Controller
{



    public function obtainUserFollowsFilteredByChat(Request $request){
        Log::info('>>>>>>>>>>>>>>');
        Log::info($request->all());


        //--------------------------------------------------

        $combinedBlockedIds = BlockedUser::select('user_blocked_id as id')
        ->where('user_id', Auth::id())
        ->union(
            BlockedUser::select('user_id as id')
                ->where('user_blocked_id', Auth::id())
        )
        ->distinct()
        ->pluck('id'); 

        //--------------------------------------------------
       
    
        $fu=FollowedUser::where('user_id',Auth::id())->pluck('user_followed_id')->toArray();
    
        $participantsQuery = User::query();
        $participantsQuery = $participantsQuery->whereIn('id',$fu);
        $participantsQuery = $participantsQuery->where('id','!=', Auth::id())->where('role_id', 2)->where('id','!=', 3);

        
        

        
    
       
        if (!empty($request->participantsIds)) {
            $participantsQuery = $participantsQuery->whereNotIn('id', $request->participantsIds);
            
        }

        $participantsQuery = $participantsQuery->whereNotIn('id', $combinedBlockedIds);

        $authId = Auth::id();
        $participantsQuery = $participantsQuery->whereExists(function ($query) use ($authId) {
            $query->selectRaw(1)
                ->from('usuarios_chats as uc1')
                ->join('usuarios_chats as uc2', 'uc1.chat_id', '=', 'uc2.chat_id')
                ->whereColumn('uc2.user_id', 'users.id')
                ->where('uc1.user_id', $authId);
        });
    
        
        $participantsIds = $participantsQuery->whereNotIn('id', $request->followsIds)->orderBy('id', 'asc')->limit(4)->pluck('id');
        $participants = $participantsQuery->whereNotIn('id', $request->followsIds)->orderBy('id', 'asc')->limit(4)->get();


        foreach($participants as $user){
            $user->hasFollow = FollowedUser::where('user_id',\Auth::id())->where('user_followed_id',$user->id)->first();
            if($request->language_code!='en'){
                Log::info("entro traducir usuario");
                $translationsController = new TranslationsController();

                $translation = $translationsController->obtainTranslateDescription($user,$request->language_code);
                Log::info($translation);
                Log::info(">>>>>>>>>>>");
                if (!empty($translation)) {
                    // Asignar la traducción de nombre si existe
                    $user->description = $translation['description'];
                    $user->proffesion = $translation['proffesion'];
                }

                $uls=UserLabel::where('user_id', $request->userId)->take(4)->get();
                Log::info("antes de traducir UserLabel");

                foreach ($uls as $ul) {
                    $translation = $translationsController->obtainTranslateUserLabel($ul, $request->language_code);
                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        $ul->value = $translation['value'];
                    }
                }
                $user->translateUserLabels=$uls;
            }
        }




        //-----TRADUCCION------------

        Log::info($request->language_code);
        if($request->language_code!='en'){
            Log::info("entro traducir usuario");
            $translationsController = new TranslationsController();
            foreach ($participants as $user) {


                $translation = $translationsController->obtainTranslateDescription($user,$request->language_code);
                Log::info($translation);
                Log::info(">>>>>>>>>>>");
                if (!empty($translation)) {
                    // Asignar la traducción de nombre si existe
                    $user->description = $translation['description'];
                    $user->proffesion = $translation['proffesion'];
                }

                $uls=UserLabel::where('user_id', $user->id)->take(4)->get();
                Log::info("antes de traducir UserLabel");

                foreach ($uls as $ul) {
                    $translation = $translationsController->obtainTranslateUserLabel($ul, $request->language_code);
                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        $ul->value = $translation['value'];
                    }
                }
                $user->translateUserLabels=$uls;
            }
            
        }


        $resultado = [
            'follows' => $participants,
            'followsIds' => $participantsIds
        ];
        
        return $resultado;
        
        }


    public function obtainUserFollows(Request $request){
        Log::info('>>>>>>>>>>>>>>');
        Log::info($request->all());


        //--------------------------------------------------

        $combinedBlockedIds = BlockedUser::select('user_blocked_id as id')
        ->where('user_id', Auth::id())
        ->union(
            BlockedUser::select('user_id as id')
                ->where('user_blocked_id', Auth::id())
        )
        ->distinct()
        ->pluck('id'); 

        //--------------------------------------------------
       
    
        $fu=FollowedUser::where('user_id',Auth::id())->pluck('user_followed_id')->toArray();
    
        $participantsQuery = User::query();
        $participantsQuery = $participantsQuery->whereIn('id',$fu);
        $participantsQuery = $participantsQuery->where('id','!=', Auth::id())->where('role_id', 2)->where('id','!=', 3);

        
        

        
    
       
        if (!empty($request->participantsIds)) {
            $participantsQuery = $participantsQuery->whereNotIn('id', $request->participantsIds);
            
        }

        $participantsQuery = $participantsQuery->whereNotIn('id', $combinedBlockedIds);
    
        
        $participantsIds = $participantsQuery->whereNotIn('id', $request->followsIds)->orderBy('id', 'asc')->limit(4)->pluck('id');
        $participants = $participantsQuery->whereNotIn('id', $request->followsIds)->orderBy('id', 'asc')->limit(4)->get();


        foreach($participants as $user){
            $user->hasFollow = FollowedUser::where('user_id',\Auth::id())->where('user_followed_id',$user->id)->first();
            if($request->language_code!='en'){
                Log::info("entro traducir usuario");
                $translationsController = new TranslationsController();

                $translation = $translationsController->obtainTranslateDescription($user,$request->language_code);
                Log::info($translation);
                Log::info(">>>>>>>>>>>");
                if (!empty($translation)) {
                    // Asignar la traducción de nombre si existe
                    $user->description = $translation['description'];
                    $user->proffesion = $translation['proffesion'];
                }

                $uls=UserLabel::where('user_id', $request->userId)->take(4)->get();
                Log::info("antes de traducir UserLabel");

                foreach ($uls as $ul) {
                    $translation = $translationsController->obtainTranslateUserLabel($ul, $request->language_code);
                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        $ul->value = $translation['value'];
                    }
                }
                $user->translateUserLabels=$uls;
            }
        }




        //-----TRADUCCION------------

        Log::info($request->language_code);
        if($request->language_code!='en'){
            Log::info("entro traducir usuario");
            $translationsController = new TranslationsController();
            foreach ($participants as $user) {


                $translation = $translationsController->obtainTranslateDescription($user,$request->language_code);
                Log::info($translation);
                Log::info(">>>>>>>>>>>");
                if (!empty($translation)) {
                    // Asignar la traducción de nombre si existe
                    $user->description = $translation['description'];
                    $user->proffesion = $translation['proffesion'];
                }

                $uls=UserLabel::where('user_id', $user->id)->take(4)->get();
                Log::info("antes de traducir UserLabel");

                foreach ($uls as $ul) {
                    $translation = $translationsController->obtainTranslateUserLabel($ul, $request->language_code);
                    if (!empty($translation)) {
                        // Asignar la traducción de nombre si existe
                        $ul->value = $translation['value'];
                    }
                }
                $user->translateUserLabels=$uls;
            }
            
        }


        $resultado = [
            'follows' => $participants,
            'followsIds' => $participantsIds
        ];
        
        return $resultado;
        
        }



    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        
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
