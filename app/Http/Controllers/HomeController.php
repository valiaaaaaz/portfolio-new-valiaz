<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use App\Models\SocialLink;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            'projects' => Project::where('is_published', true)->orderBy('sort_order')->get(),
            'profile' => Profile::first(),
            'skills' => Skill::orderBy('sort_order')->get(),
            'socials' => SocialLink::orderBy('sort_order')->get(),
        ]);
    }
}
