<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\ApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdministrationController extends Controller
{
    protected $authService;
    protected $apiService;

    public function __construct(AuthService $authService, ApiService $apiService)
    {
        $this->authService = $authService;
        $this->apiService = $apiService;
    }

    /**
     * Aplicar middleware de verificación de acceso administrativo
     */
    protected function checkAdminAccess()
{
    Log::info('=== CHECK ADMIN ACCESS METHOD START ===');
    
    // 1. Verificar autenticación
    if (!$this->authService->isLoggedIn()) {
        Log::error('checkAdminAccess: Usuario no autenticado');
        abort(403, 'Debe iniciar sesión para acceder a esta página');
    }
    
    // 2. Obtener información del usuario
    $user = $this->authService->getCurrentUser();
    Log::info('Usuario: ' . json_encode($user));
    
    // 3. Verificar acceso
    $hasAccess = $this->authService->hasAdminAccess();
    Log::info('Resultado de hasAdminAccess: ' . ($hasAccess ? 'TRUE' : 'FALSE'));
    
    if (!$hasAccess) {
        // Debug adicional
        $permissions = $this->authService->getPermissions();
        Log::error('Acceso denegado. Detalles:');
        Log::error('- Email: ' . ($user['email'] ?? 'N/A'));
        Log::error('- Permisos totales: ' . count($permissions));
        Log::error('- Primeros 5 permisos: ' . json_encode(array_slice($permissions, 0, 5)));
        
        // Verificar si tiene List company_users específicamente
        $hasListCompanyUsers = in_array('List company_users', $permissions);
        Log::error('- Tiene "List company_users"?: ' . ($hasListCompanyUsers ? 'SI' : 'NO'));
        
        abort(403, 'No tiene permisos para acceder al módulo de administración');
    }
    
    Log::info('checkAdminAccess: Acceso concedido');
    Log::info('=== CHECK ADMIN ACCESS METHOD END ===');
}

    // ===== DASHBOARD =====
    public function dashboard()
    {
        $this->checkAdminAccess();
        
        try {
            // Obtener estadísticas - manejar correctamente las respuestas
            $usersResponse = $this->apiService->get('/users/status');
            $rolesResponse = $this->apiService->get('/roles/status');
            $permissionsResponse = $this->apiService->get('/permissions/status');
            
            // Las respuestas ya son arrays, no necesitas ->json()
            $usersCount = is_array($usersResponse) ? ($usersResponse['total'] ?? 0) : 0;
            $rolesCount = is_array($rolesResponse) ? ($rolesResponse['total'] ?? 0) : 0;
            $permissionsCount = is_array($permissionsResponse) ? ($permissionsResponse['total'] ?? 0) : 0;
            
            $accessibleModules = $this->authService->getAccessibleAdminModules();
            
            return view('administration.dashboard', compact(
                'usersCount', 
                'rolesCount', 
                'permissionsCount',
                'accessibleModules'
            ));
        } catch (\Exception $e) {
            Log::error('Error loading admin dashboard: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage());
        }
    }

    // ===== USUARIOS =====
public function usersIndex(Request $request)
{
    $this->checkAdminAccess();
    
    try {
        // Parámetros para la paginación
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 10);
        
        $params = [
            'page' => $page,
            'pageSize' => $pageSize
        ];

        // Agregar parámetros de búsqueda si existen
        if ($request->has('search')) {
            $params['search'] = $request->get('search');
        }

        Log::info('Solicitando usuarios con parámetros:', $params);

        $response = $this->apiService->get('/users', $params);
        
        // Manejar la respuesta
        if (is_array($response)) {
            // Verificar si hay error en la respuesta
            if (isset($response['error'])) {
                Log::error('Error al obtener usuarios: ' . $response['error']);
                
                if (isset($response['logout']) && $response['logout']) {
                    $this->authService->logout();
                    return redirect()->route('login')->with('error', 'Sesión expirada. Por favor, inicie sesión nuevamente.');
                }
                
                return back()->with('error', $response['error']);
            }
            
            // Extraer datos basado en la estructura real
            $users = $response['data']['data'] ?? [];
            $pagination = $response['data']['pagination'] ?? [];
            
            Log::info('Datos extraídos:', [
                'users_count' => count($users),
                'pagination' => $pagination
            ]);
            
            return view('administration.users.index', [
                'users' => $users,
                'pagination' => $pagination,
                'page' => $page,
                'pageSize' => $pageSize
            ]);
            
        } else {
            Log::error('Error en la respuesta de usuarios - Tipo inesperado:', ['type' => gettype($response)]);
            return back()->with('error', 'Error al cargar usuarios: Respuesta inválida');
        }
            
    } catch (\Exception $e) {
        Log::error('Error loading users: ' . $e->getMessage());
        return back()->with('error', 'Error de conexión: ' . $e->getMessage());
    }
}

    public function usersCreate()
    {
        $this->checkAdminAccess();
        
        try {
            // Obtener roles para el formulario
            $rolesResponse = $this->apiService->get('/roles');
            $roles = is_array($rolesResponse) ? ($rolesResponse['data'] ?? []) : [];
            
            return view('administration.users.create', compact('roles'));
        } catch (\Exception $e) {
            Log::error('Error loading roles for user creation: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión');
        }
    }

    public function usersStore(Request $request)
    {
        $this->checkAdminAccess();
        
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email',
                'password' => 'required|min:6|confirmed',
                'roles' => 'array',
                'active' => 'boolean'
            ]);

            $response = $this->apiService->post('/users', $validated);
            
            // Manejar respuesta
            if (is_array($response) && isset($response['success'])) {
                return redirect()->route('administration.users.index')
                    ->with('success', 'Usuario creado exitosamente');
            }
            
            $error = is_array($response) ? ($response['message'] ?? 'Error al crear usuario') : 'Error al crear usuario';
            return back()->with('error', $error)->withInput();
            
        } catch (\Exception $e) {
            Log::error('Error creating user: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage())->withInput();
        }
    }

    public function usersEdit($id)
    {
        $this->checkAdminAccess();
        
        try {
            $userResponse = $this->apiService->get("/users/{$id}");
            $rolesResponse = $this->apiService->get('/roles');
            
            // Manejar respuestas
            $user = is_array($userResponse) ? ($userResponse['data'] ?? []) : [];
            $roles = is_array($rolesResponse) ? ($rolesResponse['data'] ?? []) : [];
            
            if (empty($user)) {
                return back()->with('error', 'Usuario no encontrado');
            }
            
            return view('administration.users.edit', compact('user', 'roles'));
        } catch (\Exception $e) {
            Log::error('Error loading user: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage());
        }
    }

    public function usersUpdate(Request $request, $id)
    {
        $this->checkAdminAccess();
        
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email',
                'roles' => 'array',
                'active' => 'boolean'
            ]);

            $response = $this->apiService->put("/users/{$id}", $validated);
            
            // Manejar respuesta
            if (is_array($response) && isset($response['success'])) {
                return redirect()->route('administration.users.index')
                    ->with('success', 'Usuario actualizado exitosamente');
            }
            
            $error = is_array($response) ? ($response['message'] ?? 'Error al actualizar usuario') : 'Error al actualizar usuario';
            return back()->with('error', $error)->withInput();
            
        } catch (\Exception $e) {
            Log::error('Error updating user: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage())->withInput();
        }
    }

    public function usersDestroy($id)
    {
        $this->checkAdminAccess();
        
        try {
            $response = $this->apiService->delete("/users/{$id}");
            
            // Manejar respuesta
            if (is_array($response) && isset($response['success'])) {
                return redirect()->route('administration.users.index')
                    ->with('success', 'Usuario eliminado exitosamente');
            }
            
            $error = is_array($response) ? ($response['message'] ?? 'Error al eliminar usuario') : 'Error al eliminar usuario';
            return back()->with('error', $error);
            
        } catch (\Exception $e) {
            Log::error('Error deleting user: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage());
        }
    }

    // ===== ROLES =====
    public function rolesIndex(Request $request)
    {
        $this->checkAdminAccess();
        
        try {
            $response = $this->apiService->get('/roles', $request->all());
            
            $roles = is_array($response) ? $response : [];
            
            return view('administration.roles.index', compact('roles'));
        } catch (\Exception $e) {
            Log::error('Error loading roles: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage());
        }
    }

    public function rolesCreate()
    {
        $this->checkAdminAccess();
        
        try {
            // Obtener permisos para el formulario
            $permissionsResponse = $this->apiService->get('/permissions');
            $permissions = is_array($permissionsResponse) ? ($permissionsResponse['data'] ?? []) : [];
            
            return view('administration.roles.create', compact('permissions'));
        } catch (\Exception $e) {
            Log::error('Error loading permissions for role creation: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión');
        }
    }

    public function rolesStore(Request $request)
    {
        $this->checkAdminAccess();
        
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'permissions' => 'array'
            ]);

            $response = $this->apiService->post('/roles', $validated);
            
            if (is_array($response) && isset($response['success'])) {
                return redirect()->route('administration.roles.index')
                    ->with('success', 'Rol creado exitosamente');
            }
            
            $error = is_array($response) ? ($response['message'] ?? 'Error al crear rol') : 'Error al crear rol';
            return back()->with('error', $error)->withInput();
            
        } catch (\Exception $e) {
            Log::error('Error creating role: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage())->withInput();
        }
    }

    public function rolesEdit($id)
    {
        $this->checkAdminAccess();
        
        try {
            $roleResponse = $this->apiService->get("/roles/{$id}");
            $permissionsResponse = $this->apiService->get('/permissions');
            
            $role = is_array($roleResponse) ? ($roleResponse['data'] ?? []) : [];
            $permissions = is_array($permissionsResponse) ? ($permissionsResponse['data'] ?? []) : [];
            
            if (empty($role)) {
                return back()->with('error', 'Rol no encontrado');
            }
            
            return view('administration.roles.edit', compact('role', 'permissions'));
        } catch (\Exception $e) {
            Log::error('Error loading role: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage());
        }
    }

    public function rolesUpdate(Request $request, $id)
    {
        $this->checkAdminAccess();
        
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'permissions' => 'array'
            ]);

            $response = $this->apiService->put("/roles/{$id}", $validated);
            
            if (is_array($response) && isset($response['success'])) {
                return redirect()->route('administration.roles.index')
                    ->with('success', 'Rol actualizado exitosamente');
            }
            
            $error = is_array($response) ? ($response['message'] ?? 'Error al actualizar rol') : 'Error al actualizar rol';
            return back()->with('error', $error)->withInput();
            
        } catch (\Exception $e) {
            Log::error('Error updating role: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage())->withInput();
        }
    }

    // ===== PERMISOS =====
    public function permissionsIndex(Request $request)
    {
        $this->checkAdminAccess();
        
        try {
            $response = $this->apiService->get('/permissions', $request->all());
            
            $permissions = is_array($response) ? $response : [];
            
            return view('administration.permissions.index', compact('permissions'));
        } catch (\Exception $e) {
            Log::error('Error loading permissions: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage());
        }
    }

    public function permissionsCreate()
    {
        $this->checkAdminAccess();
        return view('administration.permissions.create');
    }

    public function permissionsStore(Request $request)
    {
        $this->checkAdminAccess();
        
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'group' => 'required|string'
            ]);

            $response = $this->apiService->post('/permissions', $validated);
            
            if (is_array($response) && isset($response['success'])) {
                return redirect()->route('administration.permissions.index')
                    ->with('success', 'Permiso creado exitosamente');
            }
            
            $error = is_array($response) ? ($response['message'] ?? 'Error al crear permiso') : 'Error al crear permiso';
            return back()->with('error', $error)->withInput();
            
        } catch (\Exception $e) {
            Log::error('Error creating permission: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage())->withInput();
        }
    }

    public function permissionsEdit($id)
    {
        $this->checkAdminAccess();
        
        try {
            $response = $this->apiService->get("/permissions/{$id}");
            
            $permission = is_array($response) ? ($response['data'] ?? []) : [];
            
            if (empty($permission)) {
                return back()->with('error', 'Permiso no encontrado');
            }
            
            return view('administration.permissions.edit', compact('permission'));
        } catch (\Exception $e) {
            Log::error('Error loading permission: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage());
        }
    }

    public function permissionsUpdate(Request $request, $id)
    {
        $this->checkAdminAccess();
        
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'group' => 'required|string'
            ]);

            $response = $this->apiService->put("/permissions/{$id}", $validated);
            
            if (is_array($response) && isset($response['success'])) {
                return redirect()->route('administration.permissions.index')
                    ->with('success', 'Permiso actualizado exitosamente');
            }
            
            $error = is_array($response) ? ($response['message'] ?? 'Error al actualizar permiso') : 'Error al actualizar permiso';
            return back()->with('error', $error)->withInput();
            
        } catch (\Exception $e) {
            Log::error('Error updating permission: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage())->withInput();
        }
    }

    // ===== USUARIOS DE COMPAÑÍA =====
    public function companyUsersIndex(Request $request)
    {
        $this->checkAdminAccess();
        
        try {
            $currentCompany = $this->authService->getCurrentCompany();
            $params = array_merge($request->all(), ['company_id' => $currentCompany]);
            
            $response = $this->apiService->get('/company_users', $params);
            
            $companyUsers = is_array($response) ? $response : [];
            
            return view('administration.company_users.index', compact('companyUsers'));
        } catch (\Exception $e) {
            Log::error('Error loading company users: ' . $e->getMessage());
            return back()->with('error', 'Error de conexión: ' . $e->getMessage());
        }
    }
}