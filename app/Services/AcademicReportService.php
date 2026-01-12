<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class AcademicReportService
{
    protected $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.academic_api.url', env('API_BASE_URL'));
    }

    public function getLearningReport(array $params)
    {
        try {
            $token = Session::get('access_token');
            
            if (!$token) {
                Log::error('Token no disponible en sesión');
                return null;
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->timeout(60)->get($this->baseUrl . '/grades/learning_general_report', $params);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('Error en API académica', [
                'status' => $response->status(),
                'response' => $response->body(),
                'params' => $params
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Excepción en AcademicReportService', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return null;
        }
    }

    // Método para obtener reporte con reintentos
    public function getLearningReportWithRetry(array $params, int $maxRetries = 3)
    {
        $attempt = 0;
        
        while ($attempt < $maxRetries) {
            $result = $this->getLearningReport($params);
            
            if ($result !== null) {
                return $result;
            }
            
            $attempt++;
            sleep(1); // Espera 1 segundo entre intentos
        }
        
        return null;
    }
}