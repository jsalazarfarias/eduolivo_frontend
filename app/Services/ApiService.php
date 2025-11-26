<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApiService
{
    protected $baseUrl;
    protected $timeout;

    public function __construct()
    {
        $this->baseUrl = config('api.base_url');
        $this->timeout = config('api.timeout');
    }

    public function get($endpoint, $params = [])
    {
        try {
            $response = Http::timeout($this->timeout)
                ->get($this->baseUrl . $endpoint, $params);
            
            return $this->handleResponse($response);
        } catch (\Exception $e) {
            Log::error('API Request failed: ' . $e->getMessage());
            return ['error' => 'No se pudo conectar con el servidor'];
        }
    }

    public function post($endpoint, $data = [])
    {
        try {
            $response = Http::timeout($this->timeout)
                ->post($this->baseUrl . $endpoint, $data);
            
            return $this->handleResponse($response);
        } catch (\Exception $e) {
            Log::error('API Request failed: ' . $e->getMessage());
            return ['error' => 'No se pudo conectar con el servidor'];
        }
    }

    public function put($endpoint, $data = [])
    {
        try {
            $response = Http::timeout($this->timeout)
                ->put($this->baseUrl . $endpoint, $data);
            
            return $this->handleResponse($response);
        } catch (\Exception $e) {
            Log::error('API Request failed: ' . $e->getMessage());
            return ['error' => 'No se pudo conectar con el servidor'];
        }
    }

    public function delete($endpoint)
    {
        try {
            $response = Http::timeout($this->timeout)
                ->delete($this->baseUrl . $endpoint);
            
            return $this->handleResponse($response);
        } catch (\Exception $e) {
            Log::error('API Request failed: ' . $e->getMessage());
            return ['error' => 'No se pudo conectar con el servidor'];
        }
    }
public function withAuth()
{
    $authService = app(\App\Services\AuthService::class);
    $token = $authService->getAccessToken();
    
    return Http::timeout($this->timeout)
        ->withToken($token);
}
    public function withToken($token)
    {
        return Http::timeout($this->timeout)
            ->withToken($token);
    }

    private function handleResponse($response)
    {
        if ($response->successful()) {
            return $response->json();
        }

        Log::error('API Error: ' . $response->status() . ' - ' . $response->body());

        return [
            'error' => 'Error en la respuesta del servidor',
            'status' => $response->status(),
            'message' => $response->body()
        ];
    }
}