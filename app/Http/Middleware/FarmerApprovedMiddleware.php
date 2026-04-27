<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FarmerApprovedMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->is_approved) {
            return $next($request);
        }

        return redirect()->route('farmer.dashboard')->with('error', 'Your account is pending approval.');
    }
}
