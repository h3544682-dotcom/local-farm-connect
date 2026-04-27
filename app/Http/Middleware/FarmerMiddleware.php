<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FarmerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->isFarmer()) {
            if (!auth()->user()->is_active) {
                auth()->logout();
                return redirect()->route('farmer.login')->with('error', 'Your account has been suspended. Please call support.');
            }
            
            if (auth()->user()->needs_pin_reset && !$request->routeIs('farmer.pin-reset*')) {
                return redirect()->route('farmer.pin-reset');
            }

            return $next($request);
        }

        return redirect()->route('farmer.login')->with('error', 'Access denied. Farmers only.');
    }
}
