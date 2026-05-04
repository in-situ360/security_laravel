<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Cookie;
use App\Models\Visit;

class UniqueVisitor
{
    public function handle($request, Closure $next)
    {
        if (!Cookie::has('unique_visitor')) {
            $visit = Visit::firstOrCreate(['id' => 1]); 
            $visit->increment('count');

            Cookie::queue('unique_visitor', true, 60 * 24);
        }

        return $next($request);
    }
}