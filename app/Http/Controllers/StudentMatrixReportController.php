<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;

class StudentMatrixReportController extends Controller
{
    protected $apiBaseUrl;
    
    public function __construct()
    {
        $this->apiBaseUrl = env('API_BASE_URL', 'http://127.0.0.1:8001/api/v1');
    }
    
    /**
     * Obtener clase de color según calificación
     */
    public static function getGradeColor($grade)
    {
        if ($grade >= 9) return 'bg-success text-white';
        if ($grade >= 7) return 'bg-info text-white';
        if ($grade >= 5) return 'bg-warning text-dark';
        if ($grade > 0) return 'bg-danger text-white';
        return 'bg-secondary text-white';
    }
    
    /**
     * Obtener nivel de rendimiento
     */
    public static function getPerformanceLevel($average)
    {
        if ($average >= 9) return 'Excelente';
        if ($average >= 7) return 'Bueno';
        if ($average >= 5) return 'Regular';
        if ($average > 0) return 'Necesita mejorar';
        return 'No evaluado';
    }
    
    /**
     * Obtener color para nivel de rendimiento
     */
    public static function getPerformanceColor($performance)
    {
        switch($performance) {
            case 'Excelente': return 'success';
            case 'Bueno': return 'info';
            case 'Regular': return 'warning';
            case 'Necesita mejorar': return 'danger';
            default: return 'secondary';
        }
    }
    
    /**
     * Mostrar formulario para generar reporte matricial
     */
    public function index()
    {
        // Verificar autenticación
        if (!Session::has('access_token')) {
            return redirect()->route('login')->with('error', 'Por favor inicie sesión');
        }
        
        return view('reports.matrix-index');
    }
    
    /**
     * Generar y mostrar reporte matricial
     */
    public function generate(Request $request)
    {
        // Verificar autenticación
        if (!Session::has('access_token')) {
            return redirect()->route('login')->with('error', 'Por favor inicie sesión');
        }
        
        // Validar parámetros
        $validated = $request->validate([
            'company_id' => 'required|uuid',
            'educational_level_order' => 'required|integer|min:1',
            'course_order' => 'required|integer|min:1',
            'parallel_order' => 'required|integer|min:1',
            'include_educational_inputs' => 'sometimes|boolean',
            'period_id' => 'sometimes|string',
            'show_averages' => 'sometimes|boolean'
        ]);
        
        // Guardar parámetros en sesión para descargas
        Session::put('matrix_report_params', $validated);
        
        // Obtener datos del reporte
        $data = $this->fetchReportData($validated);
        
        if (isset($data['error'])) {
            return back()->with('error', $data['error'])->withInput();
        }
        
        if (!isset($data['data']['report_data'])) {
            return back()->with('error', 'No se encontraron datos para los parámetros especificados')->withInput();
        }
        
        // Procesar datos para la vista matricial
        $processedData = $this->processMatrixData($data['data']['report_data'], $validated);
        
        // Pasar los métodos estáticos a la vista
        return view('reports.student-matrix', [
            'matrixData' => $processedData['matrix'],
            'summaryData' => $processedData['summary'],
            'params' => $validated,
            'metadata' => $this->extractMetadata($data['data']['report_data'], $processedData),
            'gradeColorMethod' => [self::class, 'getGradeColor'],
            'performanceLevelMethod' => [self::class, 'getPerformanceLevel'],
            'performanceColorMethod' => [self::class, 'getPerformanceColor']
        ]);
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
            ])->timeout(120)->get($this->apiBaseUrl . '/grades/learning_general_report', $params);
            
            if ($response->successful()) {
                return $response->json();
            } else {
                Log::error('Error en API de reportes matriciales', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'params' => $params
                ]);
                
                return ['error' => 'Error ' . $response->status() . ' al obtener el reporte'];
            }
            
        } catch (\Exception $e) {
            Log::error('Excepción al obtener reporte matricial', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return ['error' => 'Error de conexión: ' . $e->getMessage()];
        }
    }
    
    /**
     * Procesar datos para vista matricial
     */
    private function processMatrixData(array $reportData, array $params)
    {
        $matrix = [];
        $summary = [
            'students' => [],
            'subjects' => [],
            'performance' => [
                'excellent' => 0,
                'good' => 0,
                'regular' => 0,
                'needs_improvement' => 0,
                'not_evaluated' => 0
            ],
            'averages' => []
        ];
        
        foreach ($reportData as $institution) {
            foreach ($institution['academic_years'] ?? [] as $academicYear) {
                foreach ($academicYear['courses'] ?? [] as $course) {
                    $courseInfo = $course['course_info'] ?? [];
                    $students = $course['students'] ?? [];
                    
                    // Obtener lista de materias
                    $subjects = [];
                    foreach ($courseInfo['subjects'] ?? [] as $subject) {
                        if ($subject['is_average'] ?? false) {
                            $subjects[$subject['id']] = [
                                'id' => $subject['id'],
                                'name' => $subject['name'],
                                'code' => $subject['code'],
                                'type' => $subject['type'],
                                'is_average' => $subject['is_average']
                            ];
                        }
                    }
                    
                    $summary['subjects'] = $subjects;
                    
                    // Procesar cada estudiante
                    foreach ($students as $student) {
                        $studentInfo = $student['student_info'];
                        $studentId = $studentInfo['id'];
                        
                        $matrix[$studentId] = [
                            'info' => [
                                'id' => $studentId,
                                'person_id' => $studentInfo['id_person'],
                                'name' => $studentInfo['name'],
                                'code' => $studentInfo['code'],
                                'legal_id' => $studentInfo['legal_id'],
                                'email' => $studentInfo['email'],
                                'photo' => $studentInfo['photo'] ?? null
                            ],
                            'subjects' => [],
                            'overall_average' => 0,
                            'performance' => '',
                            'color_class' => ''
                        ];
                        
                        $subjectAverages = [];
                        $totalAverage = 0;
                        $subjectCount = 0;
                        
                        // Procesar materias del estudiante
                        foreach ($student['subjects'] ?? [] as $subject) {
                            $subjectId = $subject['subject_info']['id'];
                            
                            if (isset($subjects[$subjectId]) && ($subject['subject_info']['is_average'] ?? false)) {
                                $subjectAverage = $subject['subject_average'] ?? 0;
                                
                                // Almacenar datos de la materia
                                $matrix[$studentId]['subjects'][$subjectId] = [
                                    'subject_id' => $subjectId,
                                    'subject_name' => $subject['subject_info']['subject_name'],
                                    'average' => $subjectAverage,
                                    'periods' => $subject['periods'] ?? [],
                                    'color_class' => self::getGradeColor($subjectAverage)
                                ];
                                
                                // Acumular para promedio general
                                $subjectAverages[] = $subjectAverage;
                                $totalAverage += $subjectAverage;
                                $subjectCount++;
                                
                                // Acumular para estadísticas de la materia
                                if (!isset($summary['averages'][$subjectId])) {
                                    $summary['averages'][$subjectId] = [
                                        'total' => 0,
                                        'count' => 0,
                                        'averages' => []
                                    ];
                                }
                                $summary['averages'][$subjectId]['total'] += $subjectAverage;
                                $summary['averages'][$subjectId]['count']++;
                                $summary['averages'][$subjectId]['averages'][] = $subjectAverage;
                            }
                        }
                        
                        // Calcular promedio general del estudiante
                        if ($subjectCount > 0) {
                            $overallAverage = $totalAverage / $subjectCount;
                            $matrix[$studentId]['overall_average'] = round($overallAverage, 2);
                            $matrix[$studentId]['performance'] = self::getPerformanceLevel($overallAverage);
                            $matrix[$studentId]['color_class'] = self::getGradeColor($overallAverage);
                            
                            // Agregar a estadísticas de rendimiento
                            $performanceKey = self::getPerformanceKey($matrix[$studentId]['performance']);
                            if (isset($summary['performance'][$performanceKey])) {
                                $summary['performance'][$performanceKey]++;
                            }
                        }
                    }
                }
            }
        }
        
        // Calcular promedios por materia
        foreach ($summary['averages'] as $subjectId => $data) {
            if ($data['count'] > 0) {
                $summary['averages'][$subjectId]['average'] = round($data['total'] / $data['count'], 2);
                $summary['averages'][$subjectId]['max'] = max($data['averages']);
                $summary['averages'][$subjectId]['min'] = min($data['averages']);
            }
        }
        
        // Ordenar estudiantes por promedio general (descendente)
        uasort($matrix, function($a, $b) {
            return $b['overall_average'] <=> $a['overall_average'];
        });
        
        return [
            'matrix' => $matrix,
            'summary' => $summary
        ];
    }
    
    /**
     * Convertir texto de rendimiento a clave para estadísticas
     */
    private static function getPerformanceKey($performanceText)
    {
        $map = [
            'Excelente' => 'excellent',
            'Bueno' => 'good',
            'Regular' => 'regular',
            'Necesita mejorar' => 'needs_improvement',
            'No evaluado' => 'not_evaluated'
        ];
        
        return $map[$performanceText] ?? 'not_evaluated';
    }
    
    /**
     * Extraer metadatos del reporte
     */
    private function extractMetadata(array $reportData, array $processedData)
    {
        if (empty($reportData)) {
            return [
                'institution_name' => 'No disponible',
                'total_students' => 0,
                'total_subjects' => 0,
                'generated_at' => now()->format('d/m/Y H:i:s')
            ];
        }
        
        $firstInstitution = $reportData[0];
        $totalStudents = count($processedData['matrix'] ?? []);
        $totalSubjects = count($processedData['summary']['subjects'] ?? []);
        
        // Obtener nombre del año académico si está disponible
        $academicYear = '';
        if (!empty($firstInstitution['academic_years'])) {
            $firstYear = $firstInstitution['academic_years'][0];
            $academicYear = $firstYear['name'] ?? '';
        }
        
        return [
            'institution_name' => $firstInstitution['name'] ?? '',
            'academic_year' => $academicYear,
            'total_students' => $totalStudents,
            'total_subjects' => $totalSubjects,
            'generated_at' => now()->format('d/m/Y H:i:s')
        ];
    }
}