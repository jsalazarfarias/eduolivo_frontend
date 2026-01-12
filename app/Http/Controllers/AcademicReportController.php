<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;

class AcademicReportController extends Controller
{
    protected $apiBaseUrl;
    
    public function __construct()
    {
        $this->apiBaseUrl = env('API_BASE_URL', 'http://127.0.0.1:8001/api/v1');
    }
    
    /**
     * Mostrar formulario para generar reporte académico
     */
    public function index()
    {
        // Verificar autenticación manualmente
        if (!Session::has('access_token')) {
            return redirect()->route('login')->with('error', 'Por favor inicie sesión');
        }
        
        return view('reports.academic-index');
    }
    
    /**
     * Mostrar reporte académico generado (GET)
     */
    public function show(Request $request)
    {
        // Verificar autenticación manualmente
        if (!Session::has('access_token')) {
            return redirect()->route('login')->with('error', 'Por favor inicie sesión');
        }
        
        // Validar parámetros
        $validated = $request->validate([
            'company_id' => 'required|uuid',
            'educational_level_order' => 'required|integer|min:1',
            'course_order' => 'required|integer|min:1',
            'parallel_order' => 'required|integer|min:1',
            'include_educational_inputs' => 'sometimes|boolean'
        ]);
        
        return $this->fetchAndDisplayReport($validated);
    }
    
    /**
     * Generar reporte (POST)
     */
    public function generate(Request $request)
    {
        // Verificar autenticación manualmente
        if (!Session::has('access_token')) {
            return redirect()->route('login')->with('error', 'Por favor inicie sesión');
        }
        
        // Validar parámetros
        $validated = $request->validate([
            'company_id' => 'required|uuid',
            'educational_level_order' => 'required|integer|min:1',
            'course_order' => 'required|integer|min:1',
            'parallel_order' => 'required|integer|min:1',
            'include_educational_inputs' => 'sometimes|boolean'
        ]);
        
        return $this->fetchAndDisplayReport($validated);
    }
    
    /**
     * Obtener reporte en formato JSON (API)
     */
    public function getJson(Request $request)
    {
        // Verificar autenticación manualmente
        if (!Session::has('access_token')) {
            return response()->json([
                'status' => 401,
                'message' => 'No autenticado'
            ], 401);
        }
        
        // Validar parámetros
        $validated = $request->validate([
            'company_id' => 'required|uuid',
            'educational_level_order' => 'required|integer',
            'course_order' => 'required|integer',
            'parallel_order' => 'required|integer',
            'include_educational_inputs' => 'sometimes|boolean'
        ]);
        
        $data = $this->fetchReportData($validated);
        
        if (isset($data['error'])) {
            return response()->json([
                'status' => 500,
                'message' => $data['error']
            ], 500);
        }
        
        return response()->json([
            'status' => 200,
            'message' => 'Reporte obtenido exitosamente',
            'data' => $data,
            'metadata' => [
                'generated_at' => now()->toISOString(),
                'params' => $validated
            ]
        ]);
    }
    
    /**
     * Descargar reporte en diferentes formatos
     */
    public function download($format)
    {
        // Verificar autenticación manualmente
        if (!Session::has('access_token')) {
            return redirect()->route('login')->with('error', 'Por favor inicie sesión');
        }
        
        // Recuperar parámetros de la sesión
        $params = Session::get('report_params', []);
        
        if (empty($params)) {
            return redirect()->route('reports.index')
                ->with('error', 'No hay parámetros de reporte guardados');
        }
        
        $data = $this->fetchReportData($params);
        
        if (isset($data['error'])) {
            return redirect()->route('reports.index')
                ->with('error', 'No se pudo generar el reporte para descarga: ' . $data['error']);
        }
        
        switch ($format) {
            case 'json':
                return response()->json($data, 200, [
                    'Content-Type' => 'application/json',
                    'Content-Disposition' => 'attachment; filename="reporte_academico_' . date('Y-m-d_H-i-s') . '.json"'
                ]);
                
            default:
                return redirect()->back()->with('error', 'Formato no soportado');
        }
    }
    
    /**
     * Método privado para obtener datos del reporte
     */
    private function fetchReportData(array $params)
    {
        // Obtener token de sesión
        $token = Session::get('access_token');
        
        if (!$token) {
            return ['error' => 'No autenticado'];
        }
        
        try {
            // Hacer petición a la API
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->timeout(60)->get($this->apiBaseUrl . '/grades/learning_general_report', $params);
            
            if ($response->successful()) {
                return $response->json();
            } else {
                Log::error('Error en API de reportes', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'params' => $params
                ]);
                
                return ['error' => 'Error ' . $response->status() . ' al obtener el reporte'];
            }
            
        } catch (\Exception $e) {
            Log::error('Excepción al obtener reporte', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return ['error' => 'Error de conexión: ' . $e->getMessage()];
        }
    }
    
    /**
     * Método privado para obtener y mostrar reporte
     */
    private function fetchAndDisplayReport(array $params)
    {
        $data = $this->fetchReportData($params);
        
        if (isset($data['error'])) {
            return back()->with('error', $data['error'])->withInput();
        }
        
        if (!isset($data['data']['report_data'])) {
            return back()->with('error', 'No se encontraron datos para los parámetros especificados')->withInput();
        }
        
        // Guardar parámetros en sesión para descargas
        Session::put('report_params', $params);
        
        // Procesar datos para la vista
        $reportData = $this->processReportData($data['data']['report_data']);
        
        return view('reports.academic-summary', [
            'reportData' => $reportData,
            'params' => $params,
            'metadata' => $this->extractMetadata($data['data']['report_data'])
        ]);
    }
    
    /**
     * Procesar datos del reporte para la vista
     */
    private function processReportData(array $reportData): array
    {
        $processed = [];
        
        foreach ($reportData as $institution) {
            $inst = [
                'id' => $institution['id'] ?? '',
                'name' => $institution['name'] ?? 'Sin nombre',
                'academic_years' => []
            ];
            
            foreach ($institution['academic_years'] ?? [] as $year) {
                $academicYear = [
                    'id' => $year['id'] ?? '',
                    'name' => $year['name'] ?? 'Sin nombre',
                    'start_date' => $year['start_date'] ?? '',
                    'end_date' => $year['end_date'] ?? '',
                    'courses' => []
                ];
                
                foreach ($year['courses'] ?? [] as $course) {
                    $courseInfo = $course['course_info'] ?? [];
                    
                    // Resumen de materias
                    $subjectsSummary = [];
                    foreach ($courseInfo['subjects'] ?? [] as $subject) {
                        $subjectsSummary[] = [
                            'name' => $subject['name'] ?? '',
                            'code' => $subject['code'] ?? '',
                            'type' => $subject['type'] ?? '',
                            'is_average' => $subject['is_average'] ?? false,
                            'is_behavior' => $subject['is_behavior'] ?? false,
                            'inputs_count' => $subject['educational_inputs_count'] ?? 0
                        ];
                    }
                    
                    // Contar tipos de materias
                    $subjectTypes = [
                        'quantitative' => 0,
                        'qualitative' => 0,
                        'behavior' => 0
                    ];
                    
                    foreach ($subjectsSummary as $subject) {
                        if ($subject['is_behavior']) {
                            $subjectTypes['behavior']++;
                        } elseif ($subject['type'] === 'Cuantitativa' || $subject['type'] === 'quantitative') {
                            $subjectTypes['quantitative']++;
                        } else {
                            $subjectTypes['qualitative']++;
                        }
                    }
                    
                    $academicYear['courses'][] = [
                        'info' => [
                            'course_id' => $courseInfo['course_id'] ?? '',
                            'name' => $courseInfo['course_name'] ?? '',
                            'parallel' => $courseInfo['parallel_name'] ?? '',
                            'section' => $courseInfo['section_name'] ?? '',
                            'modality' => $courseInfo['modality_name'] ?? '',
                            'tutor' => $courseInfo['tutor']['name'] ?? 'No asignado',
                            'tutor_email' => $courseInfo['tutor']['email'] ?? '',
                            'total_subjects' => count($courseInfo['subjects'] ?? []),
                            'total_inputs' => $courseInfo['educational_inputs_count'] ?? 0
                        ],
                        'subjects_summary' => $subjectsSummary,
                        'subject_types' => $subjectTypes,
                        'students_count' => count($course['students'] ?? [])
                    ];
                }
                
                $inst['academic_years'][] = $academicYear;
            }
            
            $processed[] = $inst;
        }
        
        return $processed;
    }
    
    /**
     * Extraer metadatos del reporte
     */
    private function extractMetadata(array $reportData): array
    {
        if (empty($reportData)) {
            return [
                'institution_name' => 'No disponible',
                'total_academic_years' => 0,
                'total_students' => 0,
                'total_courses' => 0,
                'total_subjects' => 0,
                'generated_at' => now()->format('d/m/Y H:i:s')
            ];
        }
        
        $firstInstitution = $reportData[0];
        $totalStudents = 0;
        $totalCourses = 0;
        $totalSubjects = 0;
        
        foreach ($firstInstitution['academic_years'] ?? [] as $year) {
            foreach ($year['courses'] ?? [] as $course) {
                $totalStudents += count($course['students'] ?? []);
                $totalCourses++;
                $totalSubjects += count($course['course_info']['subjects'] ?? []);
            }
        }
        
        return [
            'institution_name' => $firstInstitution['name'] ?? 'Sin nombre',
            'total_academic_years' => count($firstInstitution['academic_years'] ?? []),
            'total_students' => $totalStudents,
            'total_courses' => $totalCourses,
            'total_subjects' => $totalSubjects,
            'generated_at' => now()->format('d/m/Y H:i:s')
        ];
    }
}