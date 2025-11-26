<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class Authenticate
{
    public function handle(Request $request, Closure $next)
    {
        Log::info('Auth Middleware - Checking session for user');
        
        if (!session()->has('user')) {
            Log::warning('No user in session - Redirecting to login');
            
            // Guardar URL intended
            if (!$request->is('login')) {
                session(['url.intended' => $request->url()]);
            }
            
            return redirect('/login');
        }

        Log::info('User authenticated: ' . session('user.email'));
        return $next($request);
    }
}