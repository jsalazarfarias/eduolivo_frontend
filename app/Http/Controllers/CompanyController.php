<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Http;
use App\Services\AuthService;

class CompanyController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function select()
    {
        Log::info('=== ACCEDIENDO A COMPANY.SELECT ===');
        
        // Verificar que el usuario esté autenticado
        if (!$this->authService->isLoggedIn()) {
            Log::warning('Usuario no autenticado, redirigiendo a login');
            return redirect()->route('login');
        }
        
        // Obtener y normalizar company_ids
        $companyIds = $this->normalizeCompanyIds(Session::get('company_ids', []));
        
        // Obtener datos de compañías
        $companiesData = $this->getCompaniesData($companyIds);
        
        Log::info('Total compañías disponibles: ' . count($companyIds));
        Log::info('Datos de compañías obtenidos: ' . count($companiesData));
        
        // Obtener usuario
        $user = Session::get('user', []);
        Log::info('Usuario: ' . ($user['email'] ?? 'N/A'));
        
        // Si solo tiene una compañía, redirigir automáticamente
        if (count($companyIds) === 1) {
            Log::info('Usuario solo tiene una compañía, redirigiendo automáticamente');
            return $this->switchCompanyDirect($companyIds[0]);
        }
        
        return view('company.select', [
            'companies' => $companiesData,
            'user' => $user,
            'companyCount' => count($companyIds)
        ]);
    }
    
    /**
     * Cambia a una compañía directamente (para cuando solo hay una)
     */
    private function switchCompanyDirect($companyId)
    {
        Log::info("Cambiando automáticamente a compañía única: {$companyId}");
        
        $companiesData = Session::get('companies_data', []);
        $selectedCompany = null;
        
        foreach ($companiesData as $company) {
            if (($company['id'] ?? '') === $companyId) {
                $selectedCompany = $company;
                break;
            }
        }
        
        return $this->processCompanySwitch($companyId, $selectedCompany);
    }
    
    /**
     * Procesa el cambio de compañía
     */
    private function processCompanySwitch($companyId, $companyData = null)
    {
        try {
            Log::info("=== PROCESANDO CAMBIO A COMPAÑÍA: {$companyId} ===");
            
            // Limpiar cualquier compañía anterior
            $oldCompanyId = Session::get('current_company_id');
            if ($oldCompanyId) {
                Session::forget("user_roles_company_{$oldCompanyId}");
                Log::info("Cache de roles limpiado para compañía anterior: {$oldCompanyId}");
            }
            
            // Limpiar cache de la nueva compañía para forzar refresh
            Session::forget("user_roles_company_{$companyId}");
            
            // Limpiar rol actual
            Session::forget('current_role');
            Session::forget('current_role_id');
            
            // Establecer nueva compañía
            $companyName = $companyData['name'] ?? 'Compañía ' . $this->shortenId($companyId);
            
            session([
                'current_company_id' => $companyId,
                'current_company_name' => $companyName,
                'last_company_id' => $companyId,
                'company_selected_at' => now()->toDateTimeString()
            ]);
            
            Log::info("✅ Compañía establecida: {$companyName} ({$companyId})");
            
            // Precargar roles para esta compañía
            $this->preloadRolesForCompany($companyId);
            
            return redirect()->route('dashboard')
                ->with('success', 'Bienvenido a ' . $companyName);
                
        } catch (\Exception $e) {
            Log::error('Error procesando cambio de compañía: ' . $e->getMessage());
            return redirect()->route('company.select')
                ->with('error', 'Error al seleccionar compañía: ' . $e->getMessage());
        }
    }
    
    /**
     * Precarga los roles para una compañía específica
     */
    private function preloadRolesForCompany($companyId)
    {
        try {
            Log::info("Precargando roles para compañía: {$companyId}");
            
            $userId = $this->authService->getCurrentUserId();
            $token = Session::get('access_token');
            
            if (!$userId || !$token) {
                Log::warning('No se puede precargar roles: falta userId o token');
                return;
            }
            
            $apiUrl = env('API_URL', 'http://127.0.0.1:8001');
            $url = "{$apiUrl}/api/v1/users/{$userId}/companies/{$companyId}/roles";
            
            Log::info("URL API roles: {$url}");
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
            ])->timeout(15)->get($url);
            
            if ($response->successful()) {
                $data = $response->json();
                
                if (isset($data['data']['roles'])) {
                    $roles = $data['data']['roles'];
                    
                    // Guardar en cache
                    Session::put("user_roles_company_{$companyId}", $roles);
                    Session::put("user_roles_company_{$companyId}_timestamp", now()->toDateTimeString());
                    
                    $activeCount = count($roles['active'] ?? []);
                    $inactiveCount = count($roles['inactive'] ?? []);
                    
                    Log::info("✅ Roles precargados: {$activeCount} activos, {$inactiveCount} inactivos");
                    
                    // Establecer primer rol activo como predeterminado
                    if (!empty($roles['active'])) {
                        $firstRole = $roles['active'][0]['role']['name'] ?? null;
                        if ($firstRole && !Session::has('current_role')) {
                            Session::put('current_role', $firstRole);
                            Log::info("Rol predeterminado establecido: {$firstRole}");
                        }
                    }
                } else {
                    Log::warning('La API no devolvió datos de roles válidos');
                }
            } else {
                Log::warning("Error al precargar roles. Status: {$response->status()}");
            }
            
        } catch (\Exception $e) {
            Log::error("Error precargando roles: " . $e->getMessage());
        }
    }
    
    public function switch(Request $request)
    {
        Log::info('=== FORMULARIO DE CAMBIO DE COMPAÑÍA ===');
        
        $companyId = $request->input('company_id');
        
        if (!$companyId) {
            Log::warning('No se proporcionó company_id');
            return redirect()->route('company.select')->with('error', 'Seleccione una compañía');
        }
        
        // Normalizar company_ids de sesión
        $companyIds = $this->normalizeCompanyIds(Session::get('company_ids', []));
        
        if (!in_array($companyId, $companyIds)) {
            Log::warning('Usuario no tiene acceso a esta compañía: ' . $companyId);
            return redirect()->route('company.select')->with('error', 'No tiene acceso a esta compañía');
        }
        
        // Buscar información de la compañía seleccionada
        $companiesData = Session::get('companies_data', []);
        $selectedCompany = null;
        
        foreach ($companiesData as $company) {
            if (($company['id'] ?? '') === $companyId) {
                $selectedCompany = $company;
                break;
            }
        }
        
        return $this->processCompanySwitch($companyId, $selectedCompany);
    }
    
    /**
     * Normaliza los company_ids: convierte objetos a array de IDs simples
     */
    private function normalizeCompanyIds($companyIds)
    {
        if (empty($companyIds)) {
            return [];
        }
        
        // Si el primer elemento es un array/objeto con clave 'id'
        if (isset($companyIds[0]) && is_array($companyIds[0]) && isset($companyIds[0]['id'])) {
            return array_column($companyIds, 'id');
        }
        
        // Si ya son strings (UUIDs)
        return array_filter($companyIds, 'is_string');
    }
    
    /**
     * Obtiene datos de las compañías
     */
    private function getCompaniesData($companyIds)
    {
        // Primero intentar obtener de companies_data en sesión
        $companiesData = Session::get('companies_data', []);
        
        if (!empty($companiesData)) {
            // Filtrar solo las compañías a las que tiene acceso
            $filteredData = [];
            foreach ($companiesData as $company) {
                if (in_array($company['id'] ?? '', $companyIds)) {
                    $filteredData[] = $company;
                }
            }
            return $filteredData;
        }
        
        // Si no hay datos en sesión, crear datos básicos
        $data = [];
        foreach ($companyIds as $companyId) {
            if (!is_string($companyId)) {
                continue;
            }
            
            $data[] = [
                'id' => $companyId,
                'name' => 'Compañía ' . $this->shortenId($companyId),
                'logo' => null,
                'description' => 'ID: ' . $this->shortenId($companyId)
            ];
        }
        
        return $data;
    }
    
    /**
     * Acorta un ID para mostrar
     */
    private function shortenId($id)
    {
        if (!is_string($id) || strlen($id) < 8) {
            return 'N/A';
        }
        
        // Tomar primeros 8 caracteres
        return substr($id, 0, 8);
    }
}