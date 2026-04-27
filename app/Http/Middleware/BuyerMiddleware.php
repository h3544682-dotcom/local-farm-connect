<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BuyerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->isBuyer()) {
            return $next($request);
        }

        return redirect()->route('login')->with('error', 'Access denied. Buyers only.');
    }
}
