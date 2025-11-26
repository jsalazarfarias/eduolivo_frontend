<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\AuthService;

class CheckPermission
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function handle(Request $request, Closure $next, $permission)
    {
        if (!$this->authService->hasPermission($permission)) {
            abort(403, 'No tiene permisos para realizar esta acción');
        }

        return $next($request);
    }
}