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

    Log::info('Resultado del login completo: ' . json_encode($result));

    if (isset($result['error'])) {
        Log::error('Login error: ' . $result['error']);
        return back()->with('error', $result['error'])->withInput();
    }

    // DEBUG DETALLADO
    Log::info('=== DEBUG ESTRUCTURA RESPUESTA ===');
    Log::info('Tiene clave "data"?: ' . (isset($result['data']) ? 'SI' : 'NO'));
    if (isset($result['data'])) {
        Log::info('Claves dentro de "data": ' . implode(', ', array_keys($result['data'])));
        Log::info('Tiene company_ids en data?: ' . (isset($result['data']['company_ids']) ? 'SI' : 'NO'));
        if (isset($result['data']['company_ids'])) {
            Log::info('company_ids encontrados: ' . json_encode($result['data']['company_ids']));
        }
    }

    // OBTENER company_ids - AHORA BUSCANDO DENTRO DE 'data'
    $companyIds = [];
    
    if (isset($result['data']['company_ids']) && is_array($result['data']['company_ids'])) {
        $companyIds = $result['data']['company_ids'];
        Log::info('Company IDs obtenidos de data[company_ids]: ' . json_encode($companyIds));
    }
    // Backup: intentar obtener de session (ya que AuthService los guarda en sesión)
    elseif (session()->has('company_ids')) {
        $companyIds = session('company_ids', []);
        Log::info('Company IDs obtenidos de session: ' . json_encode($companyIds));
    }
    // Último recurso: usar el método getter del AuthService
    else {
        Log::warning('No se encontraron company_ids en data ni session');
        $companyIds = $this->authService->getCompanyIds();
        Log::info('Company IDs obtenidos de authService: ' . json_encode($companyIds));
    }
    
    $companyCount = count($companyIds);
    Log::info("Total de compañías encontradas: {$companyCount}");
    
    if ($companyCount === 0) {
        Log::warning('Usuario sin compañías asignadas - Logout forzado');
        $this->authService->logout();
        return back()->with('error', 'No tiene compañías asignadas')->withInput();
    }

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
        Log::info('Múltiples compañías - Redirigiendo a selección');
        // Guardar compañías en sesión para la vista de selección
        session(['available_companies' => $companyIds]);
        return redirect()->route('company.select');
    }

    if ($companyCount === 1) {
        Log::info('Una compañía - Estableciendo como actual');
        // Establecer la única compañía como actual
        $this->authService->setCurrentCompany($companyIds[0]);
        Log::info('Redirigiendo a dashboard');
        return redirect()->route('dashboard');
    }

    // Fallback (no debería llegar aquí)
    $this->authService->logout();
    return back()->with('error', 'Error inesperado en el login')->withInput();
}

    public function logout()
    {
        $this->authService->logout();
        return redirect()->route('login');
    }
}