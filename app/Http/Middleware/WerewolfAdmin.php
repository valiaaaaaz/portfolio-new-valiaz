<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WerewolfAdmin
{
    public function handle(Request $request, Closure $next)
    {
        return Auth::check() ? $next($request) : redirect()->route('werewolf.login');
    }
}
