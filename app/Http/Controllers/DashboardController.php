<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Http;
use App\Services\AuthService;

class DashboardController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

public function index()
{
    Log::info('=== ACCEDIENDO A DASHBOARD ===');
    
    // Verificar autenticación
    if (!$this->authService->isLoggedIn()) {
        Log::warning('Usuario no autenticado, redirigiendo a login');
        return redirect()->route('login');
    }
    
    // ===== VERIFICAR Y OBTENER COMPAÑÍA SELECCIONADA =====
    $currentCompanyId = Session::get('current_company_id');
    $companyIds = Session::get('company_ids', []);
    
    // Normalizar company_ids
    $normalizedCompanyIds = $this->normalizeCompanyIds($companyIds);
    
    Log::info("Compañía actual en sesión: {$currentCompanyId}");
    Log::info("Compañías disponibles (normalizadas): " . json_encode($normalizedCompanyIds));
    
    // Si no tiene compañía seleccionada o la compañía no está en la lista de disponibles
    if (!$currentCompanyId || !in_array($currentCompanyId, $normalizedCompanyIds)) {
        Log::info('Redirigiendo a selección de compañía');
        return redirect()->route('company.select');
    }
    
    // Si tiene múltiples compañías pero no ha seleccionado una válida
    if (count($normalizedCompanyIds) > 1 && !in_array($currentCompanyId, $normalizedCompanyIds)) {
        Log::info('Usuario tiene múltiples compañías pero no ha seleccionado una válida');
        return redirect()->route('company.select');
    }
    
    // ===== OBTENER DATOS DEL USUARIO =====
    $user = $this->authService->getCurrentUser();
    $userId = $this->authService->getCurrentUserId();
    
    Log::info("Usuario ID: {$userId}");
    Log::info("Usuario email: " . ($user['email'] ?? 'N/A'));
    
    // ===== OBTENER DATOS DE LA COMPAÑÍA ACTUAL =====
    $companiesData = Session::get('companies_data', []);
    $currentCompanyName = Session::get('current_company_name', 'Sin compañía');
    $currentCompanyData = null;
    
    // Buscar datos completos de la compañía actual
    foreach ($companiesData as $company) {
        if (($company['id'] ?? '') === $currentCompanyId) {
            $currentCompanyData = $company;
            $currentCompanyName = $company['name'] ?? $currentCompanyName;
            break;
        }
    }
    
    Log::info("Compañía actual: {$currentCompanyName} ({$currentCompanyId})");
    
    // ===== OBTENER ROLES PARA LA COMPAÑÍA ACTUAL =====
    $userRoles = [];
    $rolesInCompany = ['active' => [], 'inactive' => []];
    $rolesForFrontend = [];
    
    Log::info("Obteniendo roles para compañía: {$currentCompanyId}");
    
    if ($userId && $currentCompanyId) {
        // Cache key para esta compañía
        $cacheKey = "user_roles_company_{$currentCompanyId}";
        
        // Intentar obtener de cache primero
        $rolesInCompany = Session::get($cacheKey, ['active' => [], 'inactive' => []]);
        
        // Si no hay en cache, obtener de API
        if (empty($rolesInCompany['active']) && empty($rolesInCompany['inactive'])) {
            Log::info('No hay roles en cache, obteniendo de API...');
            $rolesInCompany = $this->getUserRolesFromAPI($userId, $currentCompanyId);
            
            // Guardar en cache si la API devolvió datos
            if (!empty($rolesInCompany['active']) || !empty($rolesInCompany['inactive'])) {
                Session::put($cacheKey, $rolesInCompany);
                Session::put("{$cacheKey}_timestamp", now()->toDateTimeString());
                Log::info('✅ Roles guardados en cache');
            }
        } else {
            Log::info('Usando roles de cache');
            $cacheTimestamp = Session::get("{$cacheKey}_timestamp", 'Desconocido');
            Log::info("Cache timestamp: {$cacheTimestamp}");
        }
        
        // Procesar roles activos
        foreach ($rolesInCompany['active'] ?? [] as $roleAssignment) {
            if (isset($roleAssignment['role']['name'])) {
                $roleName = $roleAssignment['role']['name'];
                $userRoles[] = $roleName;
                
                $rolesForFrontend[] = [
                    'id' => $roleAssignment['role']['id'] ?? null,
                    'name' => $roleName,
                    'assignment_id' => $roleAssignment['assignment']['id'] ?? null,
                    'is_active' => $roleAssignment['assignment']['is_active'] ?? true,
                    'is_valid' => $roleAssignment['assignment']['is_valid'] ?? true,
                    'is_expired' => $roleAssignment['assignment']['is_expired'] ?? false
                ];
                
                Log::info("Rol activo encontrado: {$roleName}");
            }
        }
        
        // Procesar roles inactivos
        foreach ($rolesInCompany['inactive'] ?? [] as $roleAssignment) {
            if (isset($roleAssignment['role']['name'])) {
                $roleName = $roleAssignment['role']['name'];
                $userRoles[] = $roleName . ' (inactivo)';
                
                $rolesForFrontend[] = [
                    'id' => $roleAssignment['role']['id'] ?? null,
                    'name' => $roleName,
                    'assignment_id' => $roleAssignment['assignment']['id'] ?? null,
                    'is_active' => false,
                    'is_valid' => $roleAssignment['assignment']['is_valid'] ?? false,
                    'is_expired' => $roleAssignment['assignment']['is_expired'] ?? false
                ];
                
                Log::info("Rol inactivo encontrado: {$roleName}");
            }
        }
    }
    
    // ===== FALLBACK: OBTENER ROLES DE companies_data SI NO HAY DESDE API =====
    if (empty($userRoles) && $currentCompanyData) {
        Log::info('No hay roles desde API, usando companies_data como fallback');
        $companyRoles = $currentCompanyData['roles'] ?? [];
        
        foreach ($companyRoles as $roleName) {
            $userRoles[] = $roleName;
            $rolesForFrontend[] = [
                'id' => null,
                'name' => $roleName,
                'assignment_id' => null,
                'is_active' => true,
                'is_valid' => true,
                'is_expired' => false
            ];
            Log::info("Rol desde companies_data: {$roleName}");
        }
    }
    
    // ===== ROL POR DEFECTO SI NO HAY NINGUNO =====
    if (empty($userRoles)) {
        Log::info('No se encontraron roles, usando rol por defecto');
        $userRoles = ['Usuario'];
        $rolesForFrontend[] = [
            'id' => null,
            'name' => 'Usuario',
            'assignment_id' => null,
            'is_active' => true,
            'is_valid' => true,
            'is_expired' => false
        ];
    }
    
    Log::info("Roles totales encontrados: " . count($userRoles));
    Log::info("Roles activos válidos: " . count(array_filter($rolesForFrontend, function($role) {
        return $role['is_active'] && $role['is_valid'] && !$role['is_expired'];
    })));
    
    // ===== OBTENER ROL ACTUAL =====
    $currentRole = Session::get('current_role');
    $currentRoleValid = false;
    
    // Verificar si el rol actual es válido para esta compañía
    if ($currentRole) {
        foreach ($rolesForFrontend as $role) {
            if ($role['name'] === $currentRole && $role['is_active'] && $role['is_valid'] && !$role['is_expired']) {
                $currentRoleValid = true;
                break;
            }
        }
    }
    
    // Si el rol no es válido, establecer el primer rol activo y válido
    if (!$currentRoleValid) {
        Log::info('Rol actual no válido, buscando nuevo rol...');
        $firstValidRole = null;
        
        foreach ($rolesForFrontend as $role) {
            if ($role['is_active'] && $role['is_valid'] && !$role['is_expired']) {
                $firstValidRole = $role['name'];
                break;
            }
        }
        
        $currentRole = $firstValidRole ?? ($rolesForFrontend[0]['name'] ?? 'Usuario');
        Session::put('current_role', $currentRole);
        
        Log::info("✅ Rol actual establecido a: {$currentRole}");
    }
    
    Log::info("✅ Rol actual final: {$currentRole}");
    
    // ===== CALCULAR VARIABLES DE PERMISOS =====
// Verificar si el ROL ACTUAL es "Administrator" (no solo si lo tiene en algún lado)
$isAdmin = ($currentRole === 'Administrator') || ($this->authService->isAdmin() && in_array('Administrator', $userRoles));

// También puedes usar esta versión más estricta si solo quieres el rol actual:
// $isAdmin = ($currentRole === 'Administrator');

Log::info("Verificación de admin - Rol actual: {$currentRole}");
Log::info("Rol actual es Administrator: " . (($currentRole === 'Administrator') ? 'SI' : 'NO'));
Log::info("Usuario tiene rol Administrator: " . (in_array('Administrator', $userRoles) ? 'SI' : 'NO'));
Log::info("AuthService dice que es admin: " . ($this->authService->isAdmin() ? 'SI' : 'NO'));
Log::info("Resultado final isAdmin: " . ($isAdmin ? 'SI' : 'NO'));
    $hasAdminAccess = $this->authService->hasAdminAccess() || $isAdmin;
    
    // Obtener módulos de administración
    $adminModules = [];
    if ($isAdmin || $hasAdminAccess) {
        $adminModules = $this->authService->getAccessibleAdminModules();
    }
    
    // ===== OBTENER DATOS ADICIONALES =====
    $companyIdsArray = $normalizedCompanyIds;
    $companiesDataArray = $companiesData;
    
    // Estadísticas (puedes personalizar esto según tu aplicación)
    $stats = [
        'students' => 0,
        'teachers' => 0,
        'courses' => 0,
    ];
    
    // ===== REGISTRO FINAL =====
    Log::info('=== RESUMEN DASHBOARD ===');
   // Log::info("Usuario: {$user ?? 'N/A'}");
    Log::info("Compañía: {$currentCompanyName}");
    Log::info("Rol actual: {$currentRole}");
    Log::info("Total roles: " . count($userRoles));
    Log::info("Es admin: " . ($isAdmin ? 'SI' : 'NO'));
    Log::info('=== FIN RESUMEN ===');
    
    // ===== RETORNAR VISTA =====
    return view('dashboard', [
        // Datos del usuario
        'user' => $user,
        
        // Roles y permisos
        'userRoles' => $userRoles,
        'rolesForFrontend' => $rolesForFrontend,
        'rolesInCompany' => $rolesInCompany,
        'currentRole' => $currentRole,
        
        // Datos de compañía
        'currentCompany' => $currentCompanyId,
        'currentCompanyId' => $currentCompanyId,
        'currentCompanyName' => $currentCompanyName,
        'companiesData' => $companiesDataArray,
        'companyIds' => $companyIdsArray,
        
        // Permisos y acceso
        'isAdmin' => $isAdmin,
        'hasAdminAccess' => $hasAdminAccess,
        'adminModules' => $adminModules,
        
        // Estadísticas
        'stats' => $stats,
        
        // Mensajes flash
        'success' => Session::get('success'),
        'error' => Session::get('error'),
    ]);
}

/**
 * Obtiene roles de la API para una compañía específica
 */
private function getUserRolesFromAPI($userId, $companyId)
{
    try {
        Log::info("Obteniendo roles desde API para usuario {$userId}, compañía {$companyId}");
        
        $token = Session::get('access_token');
        if (!$token) {
            Log::warning('No hay token de acceso');
            return ['active' => [], 'inactive' => []];
        }
        
        $apiUrl = env('API_URL', 'http://127.0.0.1:8001');
        $url = "{$apiUrl}/api/v1/users/{$userId}/companies/{$companyId}/roles";
        
        Log::info("URL API: {$url}");
        
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->timeout(30)->get($url);
        
        if ($response->successful()) {
            $data = $response->json();
            
            if (isset($data['status']) && $data['status'] === 200 && isset($data['data']['roles'])) {
                $roles = $data['data']['roles'];
                $activeCount = count($roles['active'] ?? []);
                $inactiveCount = count($roles['inactive'] ?? []);
                
                Log::info("✅ Roles obtenidos desde API: {$activeCount} activos, {$inactiveCount} inactivos");
                return $roles;
            } else {
                Log::warning('La API no devolvió la estructura esperada');
            }
        } else {
            Log::warning("Error al obtener roles desde API. Status: {$response->status()}");
            Log::warning("Respuesta: " . $response->body());
        }
        
        return ['active' => [], 'inactive' => []];
        
    } catch (\Exception $e) {
        Log::error('Error obteniendo roles desde API: ' . $e->getMessage());
        return ['active' => [], 'inactive' => []];
    }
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
    return array_filter($companyIds, function($id) {
        return is_string($id) && !empty($id);
    });
}

/**
 * Obtiene roles de la API para una compañía específica
 */

/**
 * Obtiene roles de la API para una compañía específica
 */


/**
 * Obtiene roles de companies_data (fallback)
 */
private function getRolesFromCompaniesData($companyId = null)
{
    $userRoles = [];
    $companiesData = session('companies_data', []);
    
    foreach ($companiesData as $company) {
        if ($companyId && ($company['id'] ?? '') !== $companyId) {
            continue;
        }
        
        $companyRoles = $company['roles'] ?? [];
        foreach ($companyRoles as $role) {
            $userRoles[] = $role;
        }
    }
    
    return array_unique($userRoles);
}

    /**
     * Llama a la API para obtener los roles del usuario en una compañía
     */
    private function callRolesAPI($userId, $companyId)
    {
        try {
            Log::info("📞 Llamando a API de roles...");
            Log::info("User ID: {$userId}");
            Log::info("Company ID: {$companyId}");
            
            // Obtener token de autenticación
            $token = session('access_token');
            if (!$token) {
                Log::error('❌ No hay token de acceso en sesión');
                return ['active' => [], 'inactive' => []];
            }
            
            Log::info('Token disponible (inicio): ' . substr($token, 0, 20) . '...');
            
            // Construir URL de la API
            $apiUrl = env('API_URL', 'http://127.0.0.1:8001');
            $url = "{$apiUrl}/api/v1/users/{$userId}/companies/{$companyId}/roles";
            
            Log::info('URL de API: ' . $url);
            
            // Realizar la petición HTTP
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->timeout(30)->get($url);
            
            $statusCode = $response->status();
            Log::info('Status Code de respuesta: ' . $statusCode);
            
            if ($response->successful()) {
                $data = $response->json();
                Log::info('Respuesta JSON recibida');
                
                // Verificar estructura de respuesta
                if (isset($data['status']) && $data['status'] === 200 && isset($data['data']['roles'])) {
                    Log::info('✅ Estructura de respuesta válida');
                    
                    $rolesData = $data['data']['roles'];
                    $activeCount = count($rolesData['active'] ?? []);
                    $inactiveCount = count($rolesData['inactive'] ?? []);
                    
                    Log::info("Roles activos encontrados: {$activeCount}");
                    Log::info("Roles inactivos encontrados: {$inactiveCount}");
                    
                    // Log detallado de roles activos
                    foreach ($rolesData['active'] ?? [] as $index => $roleAssignment) {
                        $roleName = $roleAssignment['role']['name'] ?? 'Sin nombre';
                        Log::info("  Rol activo [{$index}]: {$roleName}");
                    }
                    
                    // Log detallado de roles inactivos
                    foreach ($rolesData['inactive'] ?? [] as $index => $roleAssignment) {
                        $roleName = $roleAssignment['role']['name'] ?? 'Sin nombre';
                        Log::info("  Rol inactivo [{$index}]: {$roleName}");
                    }
                    
                    return $rolesData;
                } else {
                    Log::warning('⚠️ La respuesta no tiene la estructura esperada', [
                        'tiene_status' => isset($data['status']) ? 'SI' : 'NO',
                        'status_valor' => $data['status'] ?? 'N/A',
                        'tiene_data_roles' => isset($data['data']['roles']) ? 'SI' : 'NO'
                    ]);
                    Log::debug('Respuesta completa: ' . json_encode($data));
                }
            } else {
                $errorBody = $response->body();
                Log::error('❌ Error en la respuesta de la API', [
                    'status' => $statusCode,
                    'error' => $errorBody
                ]);
                
                // Manejar errores específicos
                if ($statusCode === 401) {
                    Log::error('🔒 Error 401: Token inválido o expirado');
                } elseif ($statusCode === 404) {
                    Log::error('🔍 Error 404: Recurso no encontrado - URL: ' . $url);
                } elseif ($statusCode === 500) {
                    Log::error('💥 Error 500: Error interno del servidor');
                }
            }
            
        } catch (\Exception $e) {
            Log::error('💥 Excepción al llamar a la API de roles: ' . $e->getMessage());
            Log::error('📄 Stack trace: ' . $e->getTraceAsString());
        }
        
        return ['active' => [], 'inactive' => []];
    }

    /**
     * Obtiene roles de companies_data (método de respaldo)
     */
 

    /**
 * Maneja el cambio de rol del usuario
 */
/**
 * Maneja el cambio de rol del usuario
 */
/**
 * Maneja el cambio de rol del usuario
 */
/**
 * Maneja el cambio de rol del usuario
 */
public function changeRole(Request $request)
{
    Log::info('=== CAMBIO DE ROL ===');
    
    try {
        $roleName = $request->input('role');
        
        if (!$roleName) {
            return response()->json([
                'success' => false,
                'message' => 'No se proporcionó un rol válido'
            ], 400);
        }
        
        // Guardar en sesión inmediatamente
        $oldRole = session('current_role', 'Sin rol');
        session(['current_role' => $roleName]);
        
        // Forzar guardar la sesión
        session()->save();
        
        Log::info("✅ Rol cambiado: {$oldRole} -> {$roleName}");
        
        return response()->json([
            'success' => true,
            'message' => 'Rol cambiado exitosamente de ' . $oldRole . ' a ' . $roleName,
            'role' => $roleName,
            'old_role' => $oldRole,
            'reload_page' => true
        ]);
        
    } catch (\Exception $e) {
        Log::error('Error en changeRole: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

/**
 * Cambia la compañía actual
 */
/**
 * Cambia la compañía actual
 */
public function switchCompany($companyId)
{
    try {
        Log::info('=== CAMBIO DE COMPAÑÍA ===');
        Log::info('Compañía solicitada: ' . $companyId);
        
        // Verificar autenticación
        if (!$this->authService->isLoggedIn()) {
            return redirect()->route('login');
        }
        
        // Obtener compañías disponibles
        $companiesData = session('companies_data', []);
        
        // Buscar la compañía solicitada
        $newCompany = null;
        foreach ($companiesData as $company) {
            if (($company['id'] ?? '') === $companyId) {
                $newCompany = $company;
                break;
            }
        }
        
        if (!$newCompany) {
            Log::warning('Compañía no encontrada: ' . $companyId);
            return redirect()->route('dashboard')
                ->with('error', 'Compañía no encontrada');
        }
        
        // Guardar compañía anterior para logs
        $oldCompanyId = session('current_company_id');
        $oldCompanyName = session('current_company_name');
        
        // Actualizar sesión con nueva compañía
        session([
            'current_company_id' => $companyId,
            'current_company_name' => $newCompany['name'] ?? 'Compañía'
        ]);
        
        // Limpiar rol actual (se establecerá automáticamente en el dashboard)
        session()->forget('current_role');
        
        Log::info("✅ Compañía cambiada: {$oldCompanyName} ({$oldCompanyId}) -> {$newCompany['name']} ({$companyId})");
        
        return redirect()->route('dashboard')
            ->with('success', 'Compañía cambiada a ' . ($newCompany['name'] ?? 'nueva compañía'));
        
    } catch (\Exception $e) {
        Log::error('Error en switchCompany: ' . $e->getMessage());
        return redirect()->route('dashboard')
            ->with('error', 'Error al cambiar de compañía');
    }
}

}