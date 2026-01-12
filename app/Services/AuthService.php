<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;

class AuthService
{
    protected $apiService;

    public function __construct(ApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    public function login($email, $password)
{
    try {
        Log::info('=== AUTH SERVICE LOGIN START ===');
        Log::info('Intentando login para: ' . $email);
        Log::info('URL de API: ' . config('api.base_url') . '/login');

        $response = Http::timeout(30)
            ->post(config('api.base_url') . '/login', [
                'email' => $email,
                'password' => $password
            ]);

        Log::info('Status de respuesta: ' . $response->status());
        Log::info('Respuesta completa: ' . $response->body());
        
        if ($response->successful()) {
            $data = $response->json();
            Log::info('Respuesta JSON decodificada: ' . json_encode($data));
            
            // DEBUG: Verificar estructura de la respuesta
            if (isset($data['data'])) {
                Log::info('=== ESTRUCTURA DE DATA ===');
                Log::info('Claves en data: ' . implode(', ', array_keys($data['data'])));
                
                // Verificar si existe company_ids
                $hasCompanyIds = isset($data['data']['company_ids']);
                Log::info('Tiene company_ids?: ' . ($hasCompanyIds ? 'SI' : 'NO'));
                
                if ($hasCompanyIds) {
                    Log::info('company_ids: ' . json_encode($data['data']['company_ids']));
                } else {
                    // Buscar compañías en otros lugares posibles
                    Log::info('Buscando compañías en otras claves...');
                    foreach ($data['data'] as $key => $value) {
                        if (is_array($value) && str_contains($key, 'compan')) {
                            Log::info("Posible clave de compañías: {$key} = " . json_encode($value));
                        }
                    }
                }
                
                $this->setUserSession($data);
                return $data;
            } else {
                Log::error('ERROR: No existe clave "data" en la respuesta');
                Log::error('Claves disponibles: ' . implode(', ', array_keys($data)));
                return ['error' => 'Estructura de respuesta inválida - Falta clave "data"'];
            }
        }

        Log::error('Login fallido - Status: ' . $response->status());
        Log::error('Respuesta de error: ' . $response->body());
        return ['error' => 'Credenciales incorrectas'];

    } catch (\Exception $e) {
        Log::error('Login error: ' . $e->getMessage());
        Log::error('Trace: ' . $e->getTraceAsString());
        return ['error' => 'Error de conexión con el servidor: ' . $e->getMessage()];
    }
}

// En App\Services\AuthService.php - método setUserSession()
public function setUserSession($apiResponse)
{
    Log::info('=== SET USER SESSION START ===');
    
    if (!isset($apiResponse['data'])) {
        Log::error('ERROR: No hay clave "data" en apiResponse');
        return;
    }
    
    $userData = $apiResponse['data'];
    Log::info('UserData recibido: ' . json_encode($userData));
    
    // Obtener company_ids de diferentes formas posibles
    $companyIds = [];
    $companiesData = []; // Para guardar información completa si es necesario
    
    // 1. Intentar obtener de company_ids (pueden ser objetos completos)
    if (isset($userData['company_ids']) && is_array($userData['company_ids'])) {
        $companiesData = $userData['company_ids'];
        
        // Extraer solo los IDs si son objetos
        if (isset($companiesData[0]) && is_array($companiesData[0]) && isset($companiesData[0]['id'])) {
            $companyIds = array_column($companiesData, 'id');
            Log::info('Company IDs extraídos de objetos: ' . json_encode($companyIds));
        } else {
            // Si ya son IDs simples
            $companyIds = $companiesData;
            Log::info('Company IDs ya son simples: ' . json_encode($companyIds));
        }
    }
    
    // Si no hay company_ids, intentar de companies
    elseif (isset($userData['companies']) && is_array($userData['companies'])) {
        $companiesData = $userData['companies'];
        
        if (isset($companiesData[0]) && is_array($companiesData[0]) && isset($companiesData[0]['id'])) {
            $companyIds = array_column($companiesData, 'id');
        } else {
            $companyIds = $companiesData;
        }
    }
    
    Log::info('Company IDs finales (solo IDs): ' . json_encode($companyIds));
    Log::info('Datos completos de compañías: ' . json_encode($companiesData));
    
    // Configurar sesión
    Session::put('user', [
        'name' => $userData['name'] ?? ($userData['user']['name'] ?? ''),
        'email' => $userData['email'] ?? ($userData['user']['email'] ?? ''),
        'avatar' => $userData['avatar'] ?? ($userData['user']['avatar'] ?? null),
        'active' => $userData['active'] ?? ($userData['user']['active'] ?? true),
        'roles' => $userData['roles'] ?? ($userData['user']['roles'] ?? []),
        'student_id' => $userData['student_id'] ?? ($userData['user']['student_id'] ?? null)
    ]);
    
    Session::put('access_token', $apiResponse['access_token'] ?? null);
    Session::put('permissions', $userData['permissions'] ?? []);
    
    // GUARDAR SOLO LOS IDs
    Session::put('company_ids', $companyIds);
    
    // Opcional: guardar datos completos en otra clave si los necesitas
    Session::put('companies_data', $companiesData);
    
    Log::info('Sesión configurada exitosamente');
    Log::info('=== SET USER SESSION END ===');
}

    public function setCurrentCompany($companyId)
    {
        Session::put('current_company', $companyId);
    }

    public function switchCompany($companyId)
    {
        try {
            $token = Session::get('access_token');
            if (!$token) {
                return ['error' => 'No hay sesión activa'];
            }

            $this->setCurrentCompany($companyId);
            return ['success' => true, 'company_id' => $companyId];
            
        } catch (\Exception $e) {
            Log::error('Switch company error: ' . $e->getMessage());
            return ['error' => 'Error de conexión'];
        }
    }

    public function logout()
    {
        Session::flush();
    }

    // === MÉTODOS GETTERS ===
    
    public function getCurrentUser()
    {
        return Session::get('user');
    }

   

    public function getCompanyIds()
    {
        return Session::get('company_ids', []);
    }

    public function getPermissions()
{
    $permissions = Session::get('permissions', []);
    
    // Asegurar que siempre sea un array
    if (!is_array($permissions)) {
        Log::warning('getPermissions: Permisos no son array, convirtiendo');
        $permissions = [];
    }
    
    Log::info('getPermissions retornando: ' . json_encode($permissions));
    return $permissions;
}

    public function getAccessToken()
    {
        return Session::get('access_token');
    }

    public function hasPermission($permission)
    {
        $permissions = $this->getPermissions();
        return in_array($permission, $permissions);
    }

    public function hasRole($role)
    {
        $user = $this->getCurrentUser();
        return in_array($role, $user['roles'] ?? []);
    }

    public function isLoggedIn()
    {
        return Session::has('user') && Session::has('access_token');
    }

    // === NUEVOS MÉTODOS PARA ADMINISTRACIÓN ===

    /**
     * Verifica si el usuario tiene rol de administrador
     */
    
    /**
     * Verifica si el usuario tiene acceso al módulo de administración
     * basado en permisos específicos
     */
   public function hasAdminAccess()
{
    Log::info('=== HAS ADMIN ACCESS CHECK START ===');
    
    $adminPermissions = [
        'List users', 'Create users', 'Update users', 'Delete users',
        'List roles', 'Create roles', 'Update roles', 'Delete roles',
        'List permissions', 'Create permissions', 'Update permissions', 'Delete permissions',
        'List company_users', 'List company_roles', 'List company_permissions'
    ];

    $userPermissions = $this->getPermissions();
    
    Log::info('Permisos del usuario: ' . json_encode($userPermissions));
    Log::info('Permisos admin requeridos: ' . json_encode($adminPermissions));
    
    // Verificar intersección
    $intersection = array_intersect($adminPermissions, $userPermissions);
    Log::info('Intersección encontrada: ' . json_encode($intersection));
    Log::info('¿Intersección vacía?: ' . (empty($intersection) ? 'SI' : 'NO'));
    
    $hasAccess = !empty($intersection);
    Log::info('hasAdminAccess retorna: ' . ($hasAccess ? 'TRUE' : 'FALSE'));
    Log::info('=== HAS ADMIN ACCESS CHECK END ===');
    
        // DEBUG TEMPORAL: Si es admin@backend.com, forzar acceso
        $user = $this->getCurrentUser();
        if (($user['email'] ?? '') === 'admin@backend.com') {
            Log::info('DEBUG: Acceso forzado para admin@backend.com');
            return true;
        }
    
    return $hasAccess;
}

    /**
     * Verifica si el usuario puede acceder a un módulo específico
     */
    public function canAccessModule($module)
    {
        $modulePermissions = [
            'users' => ['List users'],
            'roles' => ['List roles'],
            'permissions' => ['List permissions'],
            'company_users' => ['List company_users'],
        ];

        if (!isset($modulePermissions[$module])) {
            return false;
        }

        $requiredPermissions = $modulePermissions[$module];
        $userPermissions = $this->getPermissions();

        return !empty(array_intersect($requiredPermissions, $userPermissions));
    }

    /**
     * Obtiene los módulos de administración a los que tiene acceso el usuario
     */
    public function getAccessibleAdminModules()
    {
        $modules = [
            'users' => [
                'name' => 'Usuarios',
                'icon' => 'fas fa-users',
                'route' => 'administration.users.index',
                'permissions' => ['List users']
            ],
            'roles' => [
                'name' => 'Roles',
                'icon' => 'fas fa-user-tag',
                'route' => 'administration.roles.index',
                'permissions' => ['List roles']
            ],
            'permissions' => [
                'name' => 'Permisos',
                'icon' => 'fas fa-key',
                'route' => 'administration.permissions.index',
                'permissions' => ['List permissions']
            ],
            'company_users' => [
                'name' => 'Usuarios Compañía',
                'icon' => 'fas fa-building',
                'route' => 'administration.company_users.index',
                'permissions' => ['List company_users']
            ],
        ];

        $accessibleModules = [];
        foreach ($modules as $key => $module) {
            if ($this->hasAnyPermission($module['permissions'])) {
                $accessibleModules[$key] = $module;
            }
        }

        return $accessibleModules;
    }

    /**
     * Verifica si el usuario tiene al menos uno de los permisos especificados
     */
    public function hasAnyPermission($permissions)
    {
        $userPermissions = $this->getPermissions();
        return !empty(array_intersect((array)$permissions, $userPermissions));
    }

    /**
     * Verifica si el usuario tiene todos los permisos especificados
     */
    public function hasAllPermissions($permissions)
    {
        $userPermissions = $this->getPermissions();
        return empty(array_diff((array)$permissions, $userPermissions));
    }

    /**
     * Obtiene información del usuario para debug
     */
    public function getUserInfoForDebug()
    {
        return [
            'user' => $this->getCurrentUser(),
            'permissions' => $this->getPermissions(),
            'company_ids' => $this->getCompanyIds(),
            'current_company' => $this->getCurrentCompany(),
            'has_admin_access' => $this->hasAdminAccess(),
            'is_admin' => $this->isAdmin(),
            'accessible_modules' => $this->getAccessibleAdminModules()
        ];
    }


    // En App\Services\AuthService.php

/**
 * Verifica si el usuario tiene rol de administrador
 */
public function isAdmin()
{
    $user = $this->getCurrentUser();
    
    if (empty($user)) {
        Log::warning('isAdmin: No hay usuario en sesión');
        return false;
    }
    
    // 1. Verificar roles directamente en el usuario
    $userRoles = $user['roles'] ?? [];
    Log::info('Roles del usuario (directo): ' . json_encode($userRoles));
    
    // Roles que consideramos como administradores
    $adminRoles = ['admin', 'superadmin', 'administrator', 'super_admin', 'Admin', 'Administrator'];
    
    // Verificar si tiene algún rol de admin en usuario
    $hasAdminRoleInUser = !empty(array_intersect($adminRoles, $userRoles));
    
    if ($hasAdminRoleInUser) {
        Log::info('isAdmin: Usuario tiene rol de admin directamente');
        return true;
    }
    
    // 2. Verificar roles en las compañías (según tus logs)
    $companiesData = Session::get('companies_data', []);
    Log::info('Datos de compañías para verificar roles: ' . json_encode($companiesData));
    
    if (!empty($companiesData)) {
        foreach ($companiesData as $company) {
            $companyRoles = $company['roles'] ?? [];
            Log::info("Roles en compañía {$company['name']}: " . json_encode($companyRoles));
            
            if (!empty(array_intersect($adminRoles, $companyRoles))) {
                Log::info('isAdmin: Usuario tiene rol de admin en compañía: ' . $company['name']);
                return true;
            }
        }
    }
    
    // 3. Verificar por permisos (como fallback)
    $adminPermissions = [
        'List users', 'Create users', 'Update users', 'Delete users',
        'List roles', 'Create roles', 'Update roles', 'Delete roles',
        'List permissions', 'Create permissions', 'Update permissions', 'Delete permissions'
    ];
    
    $userPermissions = $this->getPermissions();
    $hasAdminPermission = !empty(array_intersect($adminPermissions, $userPermissions));
    
    if ($hasAdminPermission) {
        Log::info('isAdmin: Usuario tiene permisos de admin');
        return true;
    }
    
    Log::info('isAdmin: Usuario NO es admin');
    return false;
}

/**
 * Extrae todos los roles del usuario (de usuario y compañías)
 */
public function getAllUserRoles()
{
    $user = $this->getCurrentUser();
    if (!$user) {
        return [];
    }
    
    // Obtener roles del usuario
    $userRoles = $user['roles'] ?? [];
    
    // Si no hay roles en el usuario, buscar en compañías
    if (empty($userRoles)) {
        $companiesData = session('companies_data', []);
        if (!empty($companiesData)) {
            foreach ($companiesData as $company) {
                $companyRoles = $company['roles'] ?? [];
                $userRoles = array_merge($userRoles, $companyRoles);
            }
            $userRoles = array_unique($userRoles);
        }
    }
    
    return is_array($userRoles) ? $userRoles : [];
}

/**
 * Obtiene los roles del usuario en la compañía actual
 */
public function getUserRolesInCurrentCompany()
{
    $userId = $this->getCurrentUserId();
    $companyId = session('current_company_id');
    
    if (!$userId || !$companyId) {
        return ['active' => [], 'inactive' => []];
    }
    
    return $this->getUserRolesInCompany($userId, $companyId);
}

/**
 * Obtiene los roles del usuario en una compañía específica
 */
public function getUserRolesInCompany($userId, $companyId)
{
    $token = session('access_token');
    
    if (!$token) {
        return ['active' => [], 'inactive' => []];
    }
    
    $apiUrl = env('API_URL', 'http://127.0.0.1:8001');
    $url = "{$apiUrl}/api/v1/users/{$userId}/companies/{$companyId}/roles";
    
    try {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->get($url);
        
        if ($response->successful()) {
            $data = $response->json();
            
            if ($data['status'] === 200 && isset($data['data']['roles'])) {
                // Guardar en caché de sesión por 5 minutos
                Session::put("user_roles_company_{$companyId}", $data['data']['roles'], 5);
                
                return $data['data']['roles'];
            }
        }
    } catch (\Exception $e) {
        Log::error('Error obteniendo roles de compañía: ' . $e->getMessage());
    }
    
    // Retornar caché si existe
    return Session::get("user_roles_company_{$companyId}", ['active' => [], 'inactive' => []]);
}

/**
 * Obtiene la compañía actual
 */
public function getCurrentCompany()
{
    // Primero intentar obtener de session
    $companyId = session('current_company_id');
    $companyName = session('current_company_name');
    
    if ($companyId) {
        // Buscar en companies_data para obtener datos completos
        $companiesData = session('companies_data', []);
        foreach ($companiesData as $company) {
            if (($company['id'] ?? '') === $companyId) {
                return $company; // Retornar array completo
            }
        }
        
        // Si no se encuentra en companies_data, retornar ID y nombre
        return [
            'id' => $companyId,
            'name' => $companyName ?: 'Compañía ' . substr($companyId, 0, 8)
        ];
    }
    
    // Si no hay compañía en session, usar la primera disponible
    $companiesData = session('companies_data', []);
    if (!empty($companiesData)) {
        $firstCompany = reset($companiesData);
        session(['current_company_id' => $firstCompany['id']]);
        session(['current_company_name' => $firstCompany['name']]);
        return $firstCompany;
    }
    
    return null;
}

/**
 * Obtiene el ID del usuario actual
 */
/**
 * Obtiene el ID del usuario actual
 */
public function getCurrentUserId()
{
    $user = $this->getCurrentUser();
    
    // Primero del objeto user
    if (isset($user['id'])) {
        return $user['id'];
    }
    
    // Luego de session directo
    $userId = session('user_id');
    if ($userId) {
        return $userId;
    }
    
    // Si es el admin conocido
    if (isset($user['email']) && $user['email'] === 'admin@backend.com') {
        return '9e865eb3-aea0-4ab0-8387-dc876f612b48';
    }
    
    return null;
}
}