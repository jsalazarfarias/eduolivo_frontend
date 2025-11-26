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
            Log::info('Intentando login para: ' . $email);
            Log::info('URL de API: ' . config('api.base_url') . '/login');

            $response = Http::timeout(30)
                ->post(config('api.base_url') . '/login', [
                    'email' => $email,
                    'password' => $password
                ]);

            Log::info('Status de respuesta: ' . $response->status());
            
            if ($response->successful()) {
                $data = $response->json();
                
                if (isset($data['data'])) {
                    Log::info('Login exitoso para: ' . $email);
                    $this->setUserSession($data);
                    return $data;
                } else {
                    Log::error('Estructura de respuesta inválida', $data);
                    return ['error' => 'Estructura de respuesta inválida'];
                }
            }

            Log::error('Login fallido - Status: ' . $response->status());
            return ['error' => 'Credenciales incorrectas'];

        } catch (\Exception $e) {
            Log::error('Login error: ' . $e->getMessage());
            return ['error' => 'Error de conexión con el servidor: ' . $e->getMessage()];
        }
    }

    public function setUserSession($apiResponse)
    {
        $userData = $apiResponse['data'];
        
        Log::info('Configurando sesión para usuario: ' . $userData['name']);
        
        Session::put('user', [
            'name' => $userData['name'] ?? '',
            'email' => $userData['email'] ?? '',
            'avatar' => $userData['avatar'] ?? null,
            'active' => $userData['active'] ?? true,
            'roles' => $userData['roles'] ?? [],
            'student_id' => $userData['student_id'] ?? null
        ]);
        
        Session::put('access_token', $apiResponse['access_token'] ?? null);
        Session::put('permissions', $userData['permissions'] ?? []);
        Session::put('company_ids', $userData['company_ids'] ?? []);
        
        Log::info('Sesión configurada - Company IDs: ' . json_encode($userData['company_ids']));
        
        if (count($userData['company_ids']) === 1) {
            $this->setCurrentCompany($userData['company_ids'][0]);
            Log::info('Compañía única establecida: ' . $userData['company_ids'][0]);
        } else {
            Session::forget('current_company');
            Log::info('Múltiples compañías detectadas');
        }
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

    // === MÉTODOS GETTERS - Asegúrate de que existan ===
    
    public function getCurrentUser()
    {
        return Session::get('user');
    }

    public function getCurrentCompany()
    {
        return Session::get('current_company');
    }

    public function getCompanyIds()
    {
        return Session::get('company_ids', []);
    }

    public function getPermissions()
    {
        return Session::get('permissions', []);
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
}