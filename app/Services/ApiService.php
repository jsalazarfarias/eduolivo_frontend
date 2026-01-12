<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class ApiService
{
    protected $baseUrl;
    protected $timeout;

    public function __construct()
    {
        $this->baseUrl = config('api.base_url');
        $this->timeout = config('api.timeout', 30);
    }

    /**
     * Obtener el token de acceso de la sesión
     */
    protected function getAccessToken()
    {
        return Session::get('access_token');
    }

    /**
     * Verificar si hay un token válido
     */
    protected function hasValidToken()
    {
        $token = $this->getAccessToken();
        return !empty($token);
    }

    /**
     * Crear cliente HTTP con autenticación
     */
    protected function createHttpClient()
    {
        $http = Http::timeout($this->timeout)
            ->withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ]);

        // Agregar token si existe
        if ($this->hasValidToken()) {
            $http = $http->withToken($this->getAccessToken());
        }

        return $http;
    }

    public function get($endpoint, $params = [])
    {
        try {
            Log::info('API GET Request:', [
                'endpoint' => $endpoint,
                'params' => $params,
                'has_token' => $this->hasValidToken(),
                'token_preview' => $this->hasValidToken() ? substr($this->getAccessToken(), 0, 20) . '...' : 'No token'
            ]);

            $response = $this->createHttpClient()
                ->get($this->baseUrl . $endpoint, $params);
            
            return $this->handleResponse($response);
        } catch (\Exception $e) {
            Log::error('API GET Request failed: ' . $e->getMessage());
            return [
                'error' => 'No se pudo conectar con el servidor',
                'message' => $e->getMessage()
            ];
        }
    }

    public function post($endpoint, $data = [])
    {
        try {
            Log::info('API POST Request:', [
                'endpoint' => $endpoint,
                'has_token' => $this->hasValidToken()
            ]);

            $response = $this->createHttpClient()
                ->post($this->baseUrl . $endpoint, $data);
            
            return $this->handleResponse($response);
        } catch (\Exception $e) {
            Log::error('API POST Request failed: ' . $e->getMessage());
            return [
                'error' => 'No se pudo conectar con el servidor',
                'message' => $e->getMessage()
            ];
        }
    }

    public function put($endpoint, $data = [])
    {
        try {
            Log::info('API PUT Request:', [
                'endpoint' => $endpoint,
                'has_token' => $this->hasValidToken()
            ]);

            $response = $this->createHttpClient()
                ->put($this->baseUrl . $endpoint, $data);
            
            return $this->handleResponse($response);
        } catch (\Exception $e) {
            Log::error('API PUT Request failed: ' . $e->getMessage());
            return [
                'error' => 'No se pudo conectar con el servidor',
                'message' => $e->getMessage()
            ];
        }
    }

    public function delete($endpoint)
    {
        try {
            Log::info('API DELETE Request:', [
                'endpoint' => $endpoint,
                'has_token' => $this->hasValidToken()
            ]);

            $response = $this->createHttpClient()
                ->delete($this->baseUrl . $endpoint);
            
            return $this->handleResponse($response);
        } catch (\Exception $e) {
            Log::error('API DELETE Request failed: ' . $e->getMessage());
            return [
                'error' => 'No se pudo conectar con el servidor',
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Método para peticiones sin autenticación (login, etc.)
     */
    public function withoutAuth()
    {
        return Http::timeout($this->timeout)
            ->withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ]);
    }

    private function handleResponse($response)
    {
        Log::info('API Response:', [
            'status' => $response->status(),
            'successful' => $response->successful(),
            'body_preview' => substr($response->body(), 0, 200) . '...'
        ]);

        if ($response->successful()) {
            return $response->json();
        }

        // Manejar errores específicos
        $statusCode = $response->status();
        $errorData = [
            'error' => 'Error en la respuesta del servidor',
            'status' => $statusCode,
            'message' => $response->body()
        ];

        switch ($statusCode) {
            case 401:
                $errorData['error'] = 'No autorizado - Token inválido o expirado';
                $errorData['logout'] = true;
                break;
            case 403:
                $errorData['error'] = 'Acceso denegado - Permisos insuficientes';
                break;
            case 404:
                $errorData['error'] = 'Recurso no encontrado';
                break;
            case 422:
                $errorData['error'] = 'Error de validación';
                $errorData['validation_errors'] = $response->json();
                break;
            case 500:
                $errorData['error'] = 'Error interno del servidor';
                break;
        }

        Log::error('API Error Response: ' . json_encode($errorData));

        return $errorData;
    }
}