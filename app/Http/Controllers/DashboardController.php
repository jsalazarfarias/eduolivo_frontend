<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function index()
    {
        $user = $this->authService->getCurrentUser();
        $company = $this->authService->getCurrentCompany();
        $permissions = $this->authService->getPermissions();

        Log::info('Accediendo al dashboard - Compañía: ' . $company);

        return view('dashboard', compact('user', 'company', 'permissions'));
    }
}