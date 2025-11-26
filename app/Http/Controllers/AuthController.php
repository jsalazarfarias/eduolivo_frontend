<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class AuthController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function showLogin(Request $request)
    {
        // Guardar la URL anterior para redirigir después del login
        if (!$request->session()->has('url.intended')) {
            $request->session()->put('url.intended', URL::previous());
        }
        
        return view('auth.login');
    }

  public function login(Request $request)
{
    Log::info('=== INICIANDO LOGIN ===');
    
    $credentials = $request->validate([
        'email' => 'required|email',
        'password' => 'required'
    ]);

    $result = $this->authService->login($credentials['email'], $credentials['password']);

    if (isset($result['error'])) {
        Log::error('Login error: ' . $result['error']);
        return back()->with('error', $result['error'])->withInput();
    }

    $companyIds = $result['data']['company_ids'];
    $companyCount = count($companyIds);
    
    Log::info("Compañías encontradas: {$companyCount}");

    // OBTENER Y LIMPIAR URL INTENDED
    $intendedUrl = $request->session()->pull('url.intended');
    Log::info("URL intended encontrada: " . ($intendedUrl ?? 'NONE'));
    
    // Si la URL intended es la raíz o login, ignorarla
    if ($intendedUrl && $intendedUrl !== url('/') && $intendedUrl !== url('/login')) {
        Log::info("Redirigiendo a URL intended: {$intendedUrl}");
        return redirect($intendedUrl);
    }

    // REDIRECCIÓN NORMAL según compañías
    if ($companyCount > 1) {
        Log::info('Redirigiendo a selección de compañía');
        return redirect()->route('company.select');
    }

    if ($companyCount === 1) {
        $this->authService->setCurrentCompany($companyIds[0]);
        Log::info('Redirigiendo a dashboard');
        return redirect()->route('dashboard');
    }

    return back()->with('error', 'No tiene compañías asignadas')->withInput();
}

    public function logout()
    {
        $this->authService->logout();
        return redirect()->route('login');
    }
}