<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\AuthService;

class CheckCompany
{
    public function __construct(protected AuthService $authService) {}

    public function handle(Request $request, Closure $next)
    {
        if (!$this->authService->getCurrentCompany()) {
            return redirect()->route('company.select')
                ->with('error', 'Debe seleccionar una compañía primero');
        }

        return $next($request);
    }
}