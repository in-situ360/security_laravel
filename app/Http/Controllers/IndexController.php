<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\IndexContent;
use App\Models\Visit;
use App\Models\NewsleterUser;



//use App\Slide;

class IndexController extends Controller
{
    public function index()
    {
        $content = IndexContent::first();
        $visit = Visit::first();
        $count = $visit ? $visit->count : 0;
        $countUsers = $content->hardcode_visits ?: ($content->countdown_user + NewsleterUser::count());



        return view('index', compact('content', 'count', 'countUsers'));//, ['posts' => $posts]);//, 'slides' => $slides]);
    }

    public function brevo()
    {
        return view('brevo');
    }

    public function popup()
    {
        return view('pop-up');
    }


}
