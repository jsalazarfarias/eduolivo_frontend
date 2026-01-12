<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;

class StudentMatrixLetterReportController extends Controller
{
    protected $apiBaseUrl;
    
    public function __construct()
    {
        $this->apiBaseUrl = env('API_BASE_URL', 'http://127.0.0.1:8001/api/v1');
    }
    
    /**
     * Mostrar formulario para generar reporte matricial en letras
     */
    public function showForm()
    {
        return view('reports.matrix-letter-index');
    }
    
    /**
     * Generar y mostrar reporte matricial en letras
     */
    public function generateReport(Request $request)
    {
        try {
            // Validar parámetros
            $validated = $request->validate([
                'company_id' => 'required|uuid',
                'academic_year_id' => 'required|uuid',
                'educational_level_order' => 'required|integer|min:1',
                'course_order' => 'required|integer|min:1',
                'parallel_order' => 'required|integer|min:1',
                'use_behavior_legend' => 'sometimes|boolean',
                'include_educational_inputs' => 'sometimes|boolean',
                'test_mode' => 'sometimes|boolean'
            ]);
            
            // Determinar si estamos en modo prueba
            $isTestMode = $request->has('test_mode') && $request->test_mode;
            
            // Guardar parámetros en sesión
            Session::put('matrix_letter_report_params', $validated);
            
            // Obtener datos del reporte
            if ($isTestMode) {
                $data = $this->getTestData($validated);
                $isApiError = false;
            } else {
                try {
                    $data = $this->fetchReportData($validated);
                    $isApiError = false;
                } catch (\Exception $apiError) {
                    Log::error('Error API, usando datos de prueba: ' . $apiError->getMessage());
                    $data = $this->getTestData($validated);
                    $isApiError = true;
                    $apiErrorMessage = $apiError->getMessage();
                }
            }
            
            if (!isset($data['report_data'])) {
                return back()->with('error', 'No se encontraron datos para los parámetros especificados')->withInput();
            }
            
            // Procesar datos para la vista matricial en letras
            $processedData = $this->processMatrixLetterData($data['report_data'], $validated);
            
            // Calcular estadísticas adicionales
            $processedData = $this->calculateAdditionalStats($processedData);
            
            return view('reports.student-matrix-letter', [
                'matrixData' => $processedData['matrix'],
                'summaryData' => $processedData['summary'],
                'params' => $validated,
                'metadata' => $processedData['metadata'],
                'use_behavior_legend' => $request->has('use_behavior_legend') && $request->use_behavior_legend,
                'include_educational_inputs' => $request->has('include_educational_inputs') && $request->include_educational_inputs,
                'is_test_mode' => $isTestMode,
                'is_api_error' => $isApiError ?? false,
                'behavior_legends' => $this->getBehaviorLegends(),
                // Ya no necesitas pasar las funciones como callables
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error generando reporte matricial en letras: ' . $e->getMessage());
            return back()->with('error', 'Error al generar el reporte: ' . $e->getMessage())->withInput();
        }
    }
    
    /**
     * Obtener datos de la API para reporte en letras
     */
    private function fetchReportData(array $params)
    {
        try {
            // Parámetros para la API
            $apiParams = [
                'company_id' => $params['company_id'],
                'educational_level_order' => $params['educational_level_order'],
                'course_order' => $params['course_order'],
                'parallel_order' => $params['parallel_order'],
                'include_educational_inputs' => $params['include_educational_inputs'] ?? false
               
            ];
            
            Log::info('Consultando API para reporte en letras', [
                'url' => $this->apiBaseUrl . '/grades/learning_general_report',
                'params' => $apiParams
            ]);
            
            // Verificar si hay token de sesión
            $token = Session::get('access_token');
            $headers = [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ];
            
            if ($token) {
                $headers['Authorization'] = 'Bearer ' . $token;
            }
            
            // Intentar con POST
            $response = Http::withHeaders($headers)
                ->timeout(60)
                ->post($this->apiBaseUrl . '/grades/learning_general_report', $apiParams);
            
            if (!$response->successful()) {
                // Intentar con GET
                $response = Http::withHeaders($headers)
                    ->timeout(60)
                    ->get($this->apiBaseUrl . '/grades/learning_general_report', $apiParams);
                    
                if (!$response->successful()) {
                    throw new \Exception('Error en la API: ' . $response->status());
                }
            }
            
            $data = $response->json();
            
            Log::debug('Datos de API recibidos', [
                'status' => $data['status'] ?? 'no-status',
                'has_report_data' => isset($data['data']['report_data']),
                'structure' => array_keys($data)
            ]);
            
            if (!isset($data['data']['report_data'])) {
                throw new \Exception('La API no devolvió datos de reporte');
            }
            
            return $data['data'];
            
        } catch (\Exception $e) {
            Log::error('Error obteniendo datos de la API: ' . $e->getMessage());
            throw new \Exception('No se pudo conectar con la API de calificaciones: ' . $e->getMessage());
        }
    }
    
    /**
     * Procesar datos para vista matricial en letras
     */
    private function processMatrixLetterData(array $reportData, array $params)
{
    $matrix = [];
    $summary = [
        'subjects' => [],
        'performance' => [
            'excelente' => 0,
            'muy_bueno' => 0,
            'bueno' => 0,
            'regular' => 0,
            'debe_mejorar' => 0
        ],
        'subject_stats' => [],
        'periods' => [] // Nuevo: para almacenar información de períodos
    ];
    
    $metadata = [
        'institution_name' => '',
        'academic_year' => '',
        'class_info' => '',
        'total_students' => 0,
        'total_subjects' => 0,
        'generated_at' => now()->format('d/m/Y H:i:s')
    ];
    
    // Procesar estructura de datos de la API
    foreach ($reportData as $institution) {
        $metadata['institution_name'] = $institution['name'] ?? 'Institución Educativa';
        
        foreach ($institution['academic_years'] ?? [] as $academicYear) {
            $metadata['academic_year'] = $academicYear['name'] ?? 'Año Académico';
            
            foreach ($academicYear['courses'] ?? [] as $course) {
                $courseInfo = $course['course_info'] ?? [];
                $students = $course['students'] ?? [];
                
                // Extraer información del curso
                $metadata['class_info'] = sprintf(
                    '%s - %s - %s',
                    'Nivel ' . ($courseInfo['educational_level_order'] ?? $params['educational_level_order']),
                    'Curso ' . ($courseInfo['course_order'] ?? $params['course_order']),
                    'Paralelo ' . ($courseInfo['parallel_order'] ?? $params['parallel_order'])
                );
                
                // Obtener lista de materias que deben promediarse
                $subjects = [];
                foreach ($courseInfo['subjects'] ?? [] as $subject) {
                    if ($subject['is_average'] ?? false) {
                        $subjects[$subject['id']] = [
                            'id' => $subject['id'],
                            'name' => $subject['name'],
                            'code' => $subject['code'] ?? '',
                            'type' => $subject['type'] ?? '',
                            'is_average' => true,
                            'is_behavior' => $subject['is_behavior'] ?? false
                        ];
                    }
                }
                
                $summary['subjects'] = $subjects;
                $metadata['total_subjects'] = count($subjects);
                
                // Recolectar información de períodos únicos
                $periodsInfo = $this->collectPeriodsInfo($students, $subjects);
                $summary['periods'] = $periodsInfo['periods'];
                
                // Inicializar estadísticas por materia y período
                foreach ($subjects as $subjectId => $subject) {
                    $summary['subject_stats'][$subjectId] = [
                        'name' => $subject['name'],
                        'letter_grades' => [],
                        'period_grades' => [],
                        'count' => 0,
                        'total_numeric' => 0
                    ];
                }
                
                // Procesar cada estudiante
                foreach ($students as $index => $student) {
                    $studentInfo = $student['student_info'] ?? [];
                    $studentId = $studentInfo['id'] ?? 'student-' . ($index + 1);
                    
                    // Variables para calcular el promedio general del estudiante
                    $totalSubjectAverage = 0;
                    $countSubjectAverage = 0;
                    $subjectGrades = [];
                    
                    // Inicializar estructura del estudiante
                    $matrix[$studentId] = [
                        'info' => [
                            'id' => $studentId,
                            'name' => $studentInfo['name'] ?? 'Estudiante ' . ($index + 1),
                            'code' => $studentInfo['code'] ?? '',
                            'legal_id' => $studentInfo['legal_id'] ?? '',
                            'email' => $studentInfo['email'] ?? '',
                            'photo' => $studentInfo['photo'] ?? null
                        ],
                        'subjects' => [],
                        'overall_average' => 0,
                        'overall_letter_grade' => 'N/E',
                        'overall_behavior_legend' => 'No evaluado',
                        'period_averages' => [], // Nuevo: promedios por período
                        'attendance' => [
                            'days' => 180,
                            'justified_absences' => 0,
                            'unjustified_absences' => 0
                        ],
                        'color_class' => $this->getBehaviorColorClass('No evaluado')
                    ];
                    
                    // Inicializar acumuladores por período
                    $periodTotals = [];
                    $periodCounts = [];
                    
                    // Procesar materias del estudiante
                    foreach ($student['subjects'] ?? [] as $subject) {
                        $subjectInfo = $subject['subject_info'] ?? [];
                        $subjectId = $subjectInfo['id'] ?? null;
                        
                        // Solo procesar materias que están en la lista de materias a promediar
                        if ($subjectId && isset($subjects[$subjectId])) {
                            $letterGrade = 'N/E';
                            $numericGrade = 0;
                            $behaviorLegend = 'No evaluado';
                            $periodGrades = [];
                            $subjectPeriodAverage = 0;
                            
                            // Procesar TODOS los períodos
                            if (isset($subject['periods']) && count($subject['periods']) > 0) {
                                $periodGradesData = [];
                                $periodTotal = 0;
                                $periodCount = 0;
                                
                                foreach ($subject['periods'] as $period) {
                                    $periodId = $period['period_id'] ?? null;
                                    $periodName = $period['period_name'] ?? 'Periodo ' . ($periodCount + 1);
                                    
                                    $periodGrade = $period['period_grade'] ?? 0;
                                    $periodLetterGrade = $period['period_grade_value'] ?? 'N/E';
                                    $periodBehaviorLegend = $period['behavior_legend'] ?? 'No evaluado';
                                    
                                    // Almacenar datos del período
                                    $periodGradesData[$periodId] = [
                                        'period_id' => $periodId,
                                        'period_name' => $periodName,
                                        'grade' => $periodGrade,
                                        'letter_grade' => $periodLetterGrade,
                                        'behavior_legend' => $periodBehaviorLegend,
                                        'color_class' => $this->getLetterColorClass($periodLetterGrade),
                                        'ap' => $period['ap'] ?? 0,
                                        'average70' => $period['average70'] ?? 0,
                                        'et' => $period['et'] ?? 0,
                                        'average30' => $period['average30'] ?? 0,
                                        'skills' => $period['skills'] ?? null
                                    ];
                                    
                                    // Acumular para promedio del período
                                    if ($periodGrade > 0) {
                                        $periodTotal += $periodGrade;
                                        $periodCount++;
                                        
                                        // Acumular para promedios generales por período
                                        if (!isset($periodTotals[$periodId])) {
                                            $periodTotals[$periodId] = 0;
                                            $periodCounts[$periodId] = 0;
                                        }
                                        $periodTotals[$periodId] += $periodGrade;
                                        $periodCounts[$periodId]++;
                                    }
                                    
                                    // Si no hay period_grade_value, usar subject_average_value
                                    if (($periodLetterGrade === 'N/E' || empty($periodLetterGrade)) && isset($subject['subject_average_value'])) {
                                        $periodLetterGrade = $subject['subject_average_value'];
                                        $periodGradesData[$periodId]['letter_grade'] = $periodLetterGrade;
                                        $periodGradesData[$periodId]['color_class'] = $this->getLetterColorClass($periodLetterGrade);
                                    }
                                }
                                
                                $periodGrades = $periodGradesData;
                                
                                // Calcular promedio de la materia (promedio de todos los períodos)
                                $subjectPeriodAverage = $periodCount > 0 ? $periodTotal / $periodCount : 0;
                                
                                // Usar el último período para la calificación final si hay promedio
                                $lastPeriod = end($subject['periods']);
                                if ($subjectPeriodAverage > 0) {
                                    $letterGrade = $this->numberToLetter($subjectPeriodAverage);
                                    $numericGrade = $subjectPeriodAverage;
                                } elseif (isset($lastPeriod['period_grade_value']) && $lastPeriod['period_grade_value'] !== 'N/E') {
                                    $letterGrade = $lastPeriod['period_grade_value'];
                                    $numericGrade = $lastPeriod['period_grade'] ?? 0;
                                } else {
                                    $letterGrade = $subject['subject_average_value'] ?? 'N/E';
                                    $numericGrade = $subject['subject_average'] ?? 0;
                                }
                                
                                $behaviorLegend = $lastPeriod['behavior_legend'] ?? ($subject['behavior_legend'] ?? 'No evaluado');
                            } else {
                                // Si no hay periodos, usar datos directos del subject
                                $letterGrade = $subject['subject_average_value'] ?? 'N/E';
                                $numericGrade = $subject['subject_average'] ?? 0;
                                $behaviorLegend = $subject['behavior_legend'] ?? 'No evaluado';
                            }
                            
                            // Convertir letra a número para cálculo de promedios
                            $calculatedNumericGrade = $numericGrade > 0 ? $numericGrade : $this->letterToNumber($letterGrade);
                            
                            // Acumular para promedio general solo si es una materia que promedia
                            if ($subjects[$subjectId]['is_average'] && $calculatedNumericGrade > 0) {
                                $totalSubjectAverage += $calculatedNumericGrade;
                                $countSubjectAverage++;
                            }
                            
                            // Guardar datos de la materia CON TODOS LOS PERÍODOS
                            $matrix[$studentId]['subjects'][$subjectId] = [
                                'subject_id' => $subjectId,
                                'subject_name' => $subjectInfo['subject_name'] ?? $subjectInfo['name'] ?? $subjects[$subjectId]['name'],
                                'average_value' => $calculatedNumericGrade,
                                'letter_grade' => $letterGrade,
                                'behavior_legend' => $behaviorLegend,
                                'color_class' => $this->getLetterColorClass($letterGrade),
                                'periods' => $periodGrades, // Incluir todos los períodos
                                'period_average' => $subjectPeriodAverage
                            ];
                            
                            // Acumular estadísticas de la materia
                            if (isset($summary['subject_stats'][$subjectId]) && $letterGrade !== 'N/E') {
                                $summary['subject_stats'][$subjectId]['letter_grades'][] = $letterGrade;
                                
                                // Acumular calificaciones por período
                                foreach ($periodGrades as $periodId => $periodData) {
                                    if (!isset($summary['subject_stats'][$subjectId]['period_grades'][$periodId])) {
                                        $summary['subject_stats'][$subjectId]['period_grades'][$periodId] = [];
                                    }
                                    $summary['subject_stats'][$subjectId]['period_grades'][$periodId][] = $periodData['letter_grade'];
                                }
                                
                                $summary['subject_stats'][$subjectId]['count']++;
                                $summary['subject_stats'][$subjectId]['total_numeric'] += $calculatedNumericGrade;
                            }
                            
                            // Para materias de comportamiento, actualizar leyenda general
                            if ($subjects[$subjectId]['is_behavior'] ?? false && $behaviorLegend !== 'No evaluado') {
                                $matrix[$studentId]['overall_behavior_legend'] = $behaviorLegend;
                                $matrix[$studentId]['color_class'] = $this->getBehaviorColorClass($behaviorLegend);
                            }
                        }
                    }
                    
                    // Calcular promedio general del estudiante
                    if ($countSubjectAverage > 0) {
                        $overallAverage = $totalSubjectAverage / $countSubjectAverage;
                        $matrix[$studentId]['overall_average'] = round($overallAverage, 2);
                        $matrix[$studentId]['overall_letter_grade'] = $this->numberToLetter($overallAverage);
                    }
                    
                    // Calcular promedios por período del estudiante
                    foreach ($periodTotals as $periodId => $total) {
                        if (isset($periodCounts[$periodId]) && $periodCounts[$periodId] > 0) {
                            $matrix[$studentId]['period_averages'][$periodId] = [
                                'average' => round($total / $periodCounts[$periodId], 2),
                                'letter_grade' => $this->numberToLetter($total / $periodCounts[$periodId]),
                                'period_name' => $periodsInfo['period_names'][$periodId] ?? 'Periodo'
                            ];
                        }
                    }
                    
                    // Actualizar estadísticas de rendimiento
                    $this->updatePerformanceStats($summary, $matrix[$studentId]['overall_behavior_legend']);
                }
                
                $metadata['total_students'] = count($matrix);
            }
        }
    }
    
    // Calcular estadísticas por materia
    foreach ($summary['subject_stats'] as $subjectId => $stats) {
        if ($stats['count'] > 0) {
            $gradeDistribution = array_count_values($stats['letter_grades']);
            $summary['subject_stats'][$subjectId]['distribution'] = $gradeDistribution;
            
            // Calcular calificación más común
            if (!empty($gradeDistribution)) {
                arsort($gradeDistribution);
                $summary['subject_stats'][$subjectId]['most_common'] = array_key_first($gradeDistribution);
            }
            
            // Calcular promedio numérico de la materia
            $summary['subject_stats'][$subjectId]['average_numeric'] = 
                round($stats['total_numeric'] / $stats['count'], 2);
            
            // Calcular distribución por período
            if (isset($stats['period_grades'])) {
                foreach ($stats['period_grades'] as $periodId => $periodGrades) {
                    $periodDistribution = array_count_values($periodGrades);
                    $summary['subject_stats'][$subjectId]['period_distribution'][$periodId] = $periodDistribution;
                }
            }
        }
    }
    
    // Ordenar estudiantes por nombre
    uasort($matrix, function($a, $b) {
        return strcmp($a['info']['name'], $b['info']['name']);
    });
    
    return [
        'matrix' => $matrix,
        'summary' => $summary,
        'metadata' => $metadata
    ];
}
    
    /**
     * Calcular estadísticas adicionales
     */
    private function calculateAdditionalStats(array $processedData)
    {
        $matrix = $processedData['matrix'];
        $summary = $processedData['summary'];
        
        // Calcular promedios por materia
        foreach ($summary['subject_stats'] as $subjectId => &$stats) {
            if (isset($stats['distribution'])) {
                // Contar calificaciones por categoría
                $stats['counts_by_category'] = [
                    'excelente' => 0,
                    'muy_bueno' => 0,
                    'bueno' => 0,
                    'regular' => 0,
                    'debe_mejorar' => 0,
                    'no_evaluado' => 0
                ];
                
                foreach ($stats['distribution'] as $letter => $count) {
                    $colorClass = $this->getLetterColorClass($letter);
                    switch ($colorClass) {
                        case 'excelente':
                            $stats['counts_by_category']['excelente'] += $count;
                            break;
                        case 'muy-bueno':
                            $stats['counts_by_category']['muy_bueno'] += $count;
                            break;
                        case 'bueno':
                            $stats['counts_by_category']['bueno'] += $count;
                            break;
                        case 'regular':
                            $stats['counts_by_category']['regular'] += $count;
                            break;
                        case 'debe-mejorar':
                            $stats['counts_by_category']['debe_mejorar'] += $count;
                            break;
                        default:
                            $stats['counts_by_category']['no_evaluado'] += $count;
                    }
                }
            }
        }
        
        // Calcular estadísticas generales de rendimiento
        $summary['general_stats'] = [
            'excelente_percentage' => 0,
            'muy_bueno_percentage' => 0,
            'bueno_percentage' => 0,
            'regular_percentage' => 0,
            'debe_mejorar_percentage' => 0,
            'average_attendance' => 0
        ];
        
        $totalStudents = count($matrix);
        if ($totalStudents > 0) {
            $summary['general_stats']['excelente_percentage'] = 
                round(($summary['performance']['excelente'] / $totalStudents) * 100, 1);
            $summary['general_stats']['muy_bueno_percentage'] = 
                round(($summary['performance']['muy_bueno'] / $totalStudents) * 100, 1);
            $summary['general_stats']['bueno_percentage'] = 
                round(($summary['performance']['bueno'] / $totalStudents) * 100, 1);
            $summary['general_stats']['regular_percentage'] = 
                round(($summary['performance']['regular'] / $totalStudents) * 100, 1);
            $summary['general_stats']['debe_mejorar_percentage'] = 
                round(($summary['performance']['debe_mejorar'] / $totalStudents) * 100, 1);
        }
        
        $processedData['summary'] = $summary;
        
        return $processedData;
    }
    
    /**
     * Convertir letra de calificación a número aproximado
     */
    private function letterToNumber($letterGrade)
    {
        if (!$letterGrade || $letterGrade === 'N/E') {
            return 0;
        }
        
        $letterGrade = strtoupper(trim($letterGrade));
        
        // Mapear letras a valores numéricos aproximados
        $letterMap = [
            'A+' => 10.0, 'A' => 9.5, 'A-' => 9.0,
            'B+' => 8.5, 'B' => 8.0, 'B-' => 7.5,
            'C+' => 7.0, 'C' => 6.5, 'C-' => 6.0,
            'D+' => 5.5, 'D' => 5.0, 'D-' => 4.5,
            'E+' => 4.0, 'E' => 3.5, 'E-' => 3.0,
            'F+' => 2.5, 'F' => 2.0, 'F-' => 1.5,
            'EXCELENTE' => 9.5,
            'MUY BUENO' => 8.5,
            'BUENO' => 7.5,
            'REGULAR' => 6.0,
            'DEBE MEJORAR' => 5.0,
            'NO EVALUADO' => 0
        ];
        
        return $letterMap[$letterGrade] ?? 0;
    }
    
    /**
     * Convertir número a letra
     */
    private function numberToLetter($number)
    {
        if ($number >= 9.5) return 'A (Excelente)';
        if ($number >= 8.5) return 'B (Muy Bueno)';
        if ($number >= 7.5) return 'C (Bueno)';
        if ($number >= 6.0) return 'D (Regular)';
        if ($number > 0) return 'E (Debe Mejorar)';
        return 'N/E';
    }
    
    /**
     * Obtener clase de color para calificación en letra
     */
    public function getLetterColorClass($letterGrade)
    {
        if (!$letterGrade || $letterGrade === 'N/E') {
            return 'secondary';
        }
        
        $letterGrade = strtoupper(trim($letterGrade));
        
        // Para calificaciones A, B, C, D, E, F
        if (str_starts_with($letterGrade, 'A')) return 'excelente';
        if (str_starts_with($letterGrade, 'B')) return 'muy-bueno';
        if (str_starts_with($letterGrade, 'C')) return 'bueno';
        if (str_starts_with($letterGrade, 'D')) return 'regular';
        if (str_starts_with($letterGrade, 'E') || str_starts_with($letterGrade, 'F')) return 'debe-mejorar';
        
        // Para calificaciones en texto
        if (str_contains($letterGrade, 'EXCELENTE')) return 'excelente';
        if (str_contains($letterGrade, 'MUY BUENO')) return 'muy-bueno';
        if (str_contains($letterGrade, 'BUENO')) return 'bueno';
        if (str_contains($letterGrade, 'REGULAR')) return 'regular';
        if (str_contains($letterGrade, 'DEBE MEJORAR')) return 'debe-mejorar';
        if (str_contains($letterGrade, 'NO EVALUADO')) return 'secondary';
        
        return 'secondary';
    }
    
    /**
     * Obtener clase de color para leyenda de comportamiento
     */
    public function getBehaviorColorClass($behaviorLegend)
    {
        if (!$behaviorLegend) {
            return 'bg-secondary text-white';
        }
        
        $behaviorLegend = strtoupper(trim($behaviorLegend));
        
        if (str_contains($behaviorLegend, 'EXCELENTE')) {
            return 'bg-success text-white';
        }
        if (str_contains($behaviorLegend, 'MUY BUENO')) {
            return 'bg-info text-white';
        }
        if (str_contains($behaviorLegend, 'BUENO')) {
            return 'bg-primary text-white';
        }
        if (str_contains($behaviorLegend, 'REGULAR')) {
            return 'bg-warning text-dark';
        }
        if (str_contains($behaviorLegend, 'DEBE MEJORAR')) {
            return 'bg-danger text-white';
        }
        if (str_contains($behaviorLegend, 'NO EVALUADO')) {
            return 'bg-secondary text-white';
        }
        
        return 'bg-secondary text-white';
    }
    
    /**
     * Actualizar estadísticas de rendimiento
     */
    private function updatePerformanceStats(&$summary, $behaviorLegend)
    {
        if (!$behaviorLegend) {
            return;
        }
        
        $behaviorLegend = strtoupper(trim($behaviorLegend));
        
        if (str_contains($behaviorLegend, 'EXCELENTE')) {
            $summary['performance']['excelente']++;
        } elseif (str_contains($behaviorLegend, 'MUY BUENO')) {
            $summary['performance']['muy_bueno']++;
        } elseif (str_contains($behaviorLegend, 'BUENO')) {
            $summary['performance']['bueno']++;
        } elseif (str_contains($behaviorLegend, 'REGULAR')) {
            $summary['performance']['regular']++;
        } elseif (str_contains($behaviorLegend, 'DEBE MEJORAR')) {
            $summary['performance']['debe_mejorar']++;
        }
    }
    
    /**
     * Generar datos de prueba basados en la estructura real de la API
     */
    private function getTestData(array $params)
    {
        // Aquí iría tu método getTestData actual...
        // Mantén tu implementación existente
        return [
            'report_data' => [
                // ... estructura de prueba similar a la API real
            ]
        ];
    }
    
    /**
     * Obtener leyendas de comportamiento con colores
     */
    private function getBehaviorLegends()
    {
        return [
            'EXCELENTE' => [
                'min' => 9.5,
                'max' => 10,
                'color' => '#28a745',
                'bg_class' => 'bg-success',
                'text_class' => 'text-white'
            ],
            'MUY BUENO' => [
                'min' => 8.5,
                'max' => 9.4,
                'color' => '#20c997',
                'bg_class' => 'bg-info',
                'text_class' => 'text-white'
            ],
            'BUENO' => [
                'min' => 7.5,
                'max' => 8.4,
                'color' => '#17a2b8',
                'bg_class' => 'bg-primary',
                'text_class' => 'text-white'
            ],
            'REGULAR' => [
                'min' => 6.0,
                'max' => 7.4,
                'color' => '#ffc107',
                'bg_class' => 'bg-warning',
                'text_class' => 'text-dark'
            ],
            'DEBE MEJORAR' => [
                'min' => 0,
                'max' => 5.9,
                'color' => '#dc3545',
                'bg_class' => 'bg-danger',
                'text_class' => 'text-white'
            ]
        ];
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
        if ($average >= 9.5) return 'Excelente';
        if ($average >= 8.5) return 'Muy Bueno';
        if ($average >= 7.5) return 'Bueno';
        if ($average >= 6.0) return 'Regular';
        if ($average > 0) return 'Debe Mejorar';
        return 'No evaluado';
    }
    
    /**
     * Obtener color para nivel de rendimiento
     */
    public static function getPerformanceColor($performance)
    {
        switch($performance) {
            case 'Excelente': return 'success';
            case 'Muy Bueno': return 'info';
            case 'Bueno': return 'primary';
            case 'Regular': return 'warning';
            case 'Debe Mejorar': return 'danger';
            default: return 'secondary';
        }
    }
    private function collectPeriodsInfo($students, $subjects)
{
    $periods = [];
    $periodNames = [];
    
    foreach ($students as $student) {
        foreach ($student['subjects'] ?? [] as $subject) {
            $subjectInfo = $subject['subject_info'] ?? [];
            $subjectId = $subjectInfo['id'] ?? null;
            
            if ($subjectId && isset($subjects[$subjectId]) && isset($subject['periods'])) {
                foreach ($subject['periods'] as $period) {
                    $periodId = $period['period_id'] ?? null;
                    if ($periodId) {
                        if (!isset($periods[$periodId])) {
                            $periods[$periodId] = [
                                'id' => $periodId,
                                'name' => $period['period_name'] ?? 'Periodo',
                                'order' => count($periods) + 1
                            ];
                            $periodNames[$periodId] = $period['period_name'] ?? 'Periodo';
                        }
                    }
                }
            }
        }
        
        // Solo necesitamos revisar un estudiante para obtener los períodos
        break;
    }
    
    // Ordenar períodos por orden
    uasort($periods, function($a, $b) {
        return $a['order'] <=> $b['order'];
    });
    
    return [
        'periods' => $periods,
        'period_names' => $periodNames
    ];
}
}