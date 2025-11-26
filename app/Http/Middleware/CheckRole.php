<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\AuthService;

class CheckRole
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function handle(Request $request, Closure $next, $role, $institutionId = null)
    {
        if (!$this->authService->hasRole($role, $institutionId)) {
            abort(403, 'No tiene el rol necesario para realizar esta acción');
        }

        return $next($request);
    }
}