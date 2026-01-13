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
            $processedData = $this->processMatrixLetterData($data['report_data']);
            
            return view('reports.student-matrix-letter', [
                 'matrixData' => $processedData['matrix'],
    'summaryData' => array_merge($processedData['summary'], [
        'subjects_by_type' => $this->organizeSubjectsByType($processedData['summary']['subjects'] ?? []),
        'periods_count' => count($processedData['summary']['periods'] ?? [])
    ]),
                'params' => $validated,
                'metadata' => $processedData['metadata'],
                'use_behavior_legend' => $request->has('use_behavior_legend') && $request->use_behavior_legend,
                'is_test_mode' => $isTestMode,
                'is_api_error' => $isApiError ?? false,
                'behavior_legends' => $this->getBehaviorLegends(),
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
                'parallel_order' => $params['parallel_order']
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
     * Procesar datos para vista matricial en letras - TODAS LAS MATERIAS
     */
    private function processMatrixLetterData(array $reportData)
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
            'periods' => [],
            'subject_types' => [] // Nuevo: para agrupar por tipo de materia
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
                        'Nivel ' . ($courseInfo['educational_level_order'] ?? ''),
                        'Curso ' . ($courseInfo['course_order'] ?? ''),
                        'Paralelo ' . ($courseInfo['parallel_order'] ?? '')
                    );
                    
                    // 1. Obtener lista de TODAS las materias (no solo is_average = true)
                    $allSubjects = [];
                    foreach ($courseInfo['subjects'] ?? [] as $subject) {
                        $subjectId = $subject['id'] ?? null;
                        $subjectType = $subject['subject_type'] ?? 'unknown';
                        
                        if ($subjectId) {
                           $allSubjects[$subjectId] = [
    'id' => $subjectId,
    'name' => $subject['name'] ?? '',
    'code' => $subject['code'] ?? '',
    'type' => $subject['subject_type'] ?? 'unknown', // Usar subject_type
    'is_average' => $subject['is_average'] ?? false, // <-- AQUÍ ESTÁ LA CLAVE
    'is_behavior' => $subject['is_behavior'] ?? false
];
                            
                            // Agrupar por tipo de materia para el resumen
                            if (!isset($summary['subject_types'][$subjectType])) {
                                $summary['subject_types'][$subjectType] = [];
                            }
                            $summary['subject_types'][$subjectType][] = $subjectId;
                        }
                    }
                    
                    $summary['subjects'] = $allSubjects;
                    $metadata['total_subjects'] = count($allSubjects);
                    
                    // 2. Recolectar información de períodos (de todas las materias)
                    $periodsInfo = $this->collectPeriodsInfo($students, $allSubjects);
                    $summary['periods'] = $periodsInfo['periods'];
                    
                    // 3. Procesar cada estudiante
                    foreach ($students as $index => $student) {
                        $studentInfo = $student['student_info'] ?? [];
                        $studentId = $studentInfo['id'] ?? 'student-' . ($index + 1);
                        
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
                            'overall_average_letter' => $student['general_average_value'] ?? 'N/E',
                            'overall_behavior_legend' => $student['general_behavior_average_legend'] ?? 'No evaluado',
                            'color_class' => $this->getBehaviorColorClass($student['general_behavior_average_legend'] ?? 'No evaluado'),
                            'subject_types_summary' => [] // Nuevo: resumen por tipo de materia
                        ];
                        
                        // Inicializar acumuladores por tipo de materia
                        $typeCounters = [];
                        
                        // 4. Procesar TODAS las materias del estudiante
                        foreach ($student['subjects'] ?? [] as $subject) {
                            $subjectInfo = $subject['subject_info'] ?? [];
                            $subjectId = $subjectInfo['id'] ?? null;
                            $subjectType = $subjectInfo['subject_type'] ?? 'unknown';
                            
                            // Solo procesar materias que están en la lista de materias del curso
                            if ($subjectId && isset($allSubjects[$subjectId])) {
                                $periodGrades = [];
                                $lastPeriodLetter = 'N/E';
                                $subjectLetterGrade = 'N/E';
                                
                                // 5. Procesar períodos para obtener period_grade_value
                                if (isset($subject['periods']) && count($subject['periods']) > 0) {
                                    foreach ($subject['periods'] as $period) {
                                        $periodId = $period['period_id'] ?? null;
                                        $periodName = $period['period_name'] ?? 'Periodo';
                                        $periodLetterGrade = $period['period_grade_value'] ?? 'N/E';
                                        
                                        // Guardar la calificación en letras del período
                                        $periodGrades[$periodId] = [
                                            'period_id' => $periodId,
                                            'period_name' => $periodName,
                                            'letter_grade' => $periodLetterGrade,
                                            'color_class' => $this->getLetterColorClass($periodLetterGrade)
                                        ];
                                        
                                        // Guardar la última calificación no N/E
                                        if ($periodLetterGrade !== 'N/E') {
                                            $lastPeriodLetter = $periodLetterGrade;
                                        }
                                    }
                                }
                                
                                // 6. Determinar la calificación final de la materia
                                // Prioridad: subject_average_value > último period_grade_value
                                if (isset($subject['subject_average_value']) && $subject['subject_average_value'] !== 'N/E') {
                                    $subjectLetterGrade = $subject['subject_average_value'];
                                } elseif ($lastPeriodLetter !== 'N/E') {
                                    $subjectLetterGrade = $lastPeriodLetter;
                                }
                                
                                // Guardar datos de la materia (TODAS, sin filtrar por is_average)
                                $matrix[$studentId]['subjects'][$subjectId] = [
                                    'subject_id' => $subjectId,
                                    'subject_name' => $subjectInfo['subject_name'] ?? $subjectInfo['name'] ?? $allSubjects[$subjectId]['name'],
                                    'subject_type' => $subjectType,
                                    'letter_grade' => $subjectLetterGrade,
                                    'color_class' => $this->getLetterColorClass($subjectLetterGrade),
                                    'periods' => $periodGrades,
                                    'is_average' => $allSubjects[$subjectId]['is_average'],
                                    'is_behavior' => $allSubjects[$subjectId]['is_behavior']
                                ];
                                
                                // 7. Contar por tipo de materia para el resumen del estudiante
                                if (!isset($typeCounters[$subjectType])) {
                                    $typeCounters[$subjectType] = ['count' => 0, 'letter_grades' => []];
                                }
                                $typeCounters[$subjectType]['count']++;
                                if ($subjectLetterGrade !== 'N/E') {
                                    $typeCounters[$subjectType]['letter_grades'][] = $subjectLetterGrade;
                                }
                                
                                // 8. Acumular estadísticas globales de la materia
                                if (!isset($summary['subject_stats'][$subjectId])) {
                                    $summary['subject_stats'][$subjectId] = [
                                        'name' => $subjectInfo['subject_name'] ?? $subjectInfo['name'] ?? $allSubjects[$subjectId]['name'],
                                        'type' => $subjectType,
                                        'letter_grades' => [],
                                        'period_grades' => [],
                                        'count' => 0,
                                        'is_average' => $allSubjects[$subjectId]['is_average'],
                                        'is_behavior' => $allSubjects[$subjectId]['is_behavior']
                                    ];
                                }
                                
                                if ($subjectLetterGrade !== 'N/E') {
                                    $summary['subject_stats'][$subjectId]['letter_grades'][] = $subjectLetterGrade;
                                    $summary['subject_stats'][$subjectId]['count']++;
                                    
                                    // Acumular por período
                                    foreach ($periodGrades as $periodId => $periodData) {
                                        if (!isset($summary['subject_stats'][$subjectId]['period_grades'][$periodId])) {
                                            $summary['subject_stats'][$subjectId]['period_grades'][$periodId] = [];
                                        }
                                        $summary['subject_stats'][$subjectId]['period_grades'][$periodId][] = $periodData['letter_grade'];
                                    }
                                }
                            }
                        }
                        
                        // 9. Calcular resumen por tipo de materia para el estudiante
                        foreach ($typeCounters as $type => $data) {
                            if ($data['count'] > 0) {
                                $matrix[$studentId]['subject_types_summary'][$type] = [
                                    'count' => $data['count'],
                                    'letter_grades' => $data['letter_grades']
                                ];
                            }
                        }
                        
                        // 10. Actualizar estadísticas de rendimiento basadas en el promedio general
                        $this->updatePerformanceStats($summary, $matrix[$studentId]['overall_average_letter']);
                    }
                    
                    $metadata['total_students'] = count($matrix);
                }
            }
        }
        
        // 11. Calcular estadísticas por materia
        foreach ($summary['subject_stats'] as $subjectId => &$stats) {
            if ($stats['count'] > 0) {
                $gradeDistribution = array_count_values($stats['letter_grades']);
                $stats['distribution'] = $gradeDistribution;
                
                // Calcular calificación más común
                if (!empty($gradeDistribution)) {
                    arsort($gradeDistribution);
                    $stats['most_common'] = array_key_first($gradeDistribution);
                }
                
                // Calcular distribución por período
                if (isset($stats['period_grades'])) {
                    foreach ($stats['period_grades'] as $periodId => $periodGrades) {
                        $periodDistribution = array_count_values($periodGrades);
                        $stats['period_distribution'][$periodId] = $periodDistribution;
                    }
                }
            }
        }
        
        // 12. Ordenar materias por tipo para mejor presentación
        $sortedSubjects = [];
        $subjectTypesOrder = ['Cuantitativa', 'quantitative', 'qualitative', 'unknown'];
        
        foreach ($subjectTypesOrder as $type) {
            if (isset($summary['subject_types'][$type])) {
                foreach ($summary['subject_types'][$type] as $subjectId) {
                    if (isset($summary['subject_stats'][$subjectId])) {
                        $sortedSubjects[$subjectId] = $summary['subject_stats'][$subjectId];
                    }
                }
            }
        }
        
        // Añadir cualquier materia que no esté en los tipos conocidos
        foreach ($summary['subject_stats'] as $subjectId => $stats) {
            if (!isset($sortedSubjects[$subjectId])) {
                $sortedSubjects[$subjectId] = $stats;
            }
        }
        
        $summary['subject_stats'] = $sortedSubjects;
        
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
     * Recolectar información de períodos de TODAS las materias
     */
    private function collectPeriodsInfo($students, $allSubjects)
    {
        $periods = [];
        $periodNames = [];
        
        foreach ($students as $student) {
            foreach ($student['subjects'] ?? [] as $subject) {
                $subjectInfo = $subject['subject_info'] ?? [];
                $subjectId = $subjectInfo['id'] ?? null;
                
                // Verificar todas las materias, no solo is_average
                if ($subjectId && isset($allSubjects[$subjectId]) && isset($subject['periods'])) {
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
    
    /**
     * Actualizar estadísticas de rendimiento basadas en letras
     */
    private function updatePerformanceStats(&$summary, $letterGrade)
    {
        if (!$letterGrade || $letterGrade === 'N/E') {
            return;
        }
        
        $letterGrade = strtoupper(trim($letterGrade));
        
        // Usar la lógica de color para determinar la categoría
        $colorClass = $this->getLetterColorClass($letterGrade);
        
        switch ($colorClass) {
            case 'excelente':
                $summary['performance']['excelente']++;
                break;
            case 'muy-bueno':
                $summary['performance']['muy_bueno']++;
                break;
            case 'bueno':
                $summary['performance']['bueno']++;
                break;
            case 'regular':
                $summary['performance']['regular']++;
                break;
            case 'debe-mejorar':
                $summary['performance']['debe_mejorar']++;
                break;
        }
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
        
        return 'bg-secondary text-white';
    }
    
    /**
     * Obtener leyendas de comportamiento con colores
     */
    private function getBehaviorLegends()
    {
        return [
            'EXCELENTE' => [
                'color' => '#28a745',
                'bg_class' => 'bg-success',
                'text_class' => 'text-white'
            ],
            'MUY BUENO' => [
                'color' => '#20c997',
                'bg_class' => 'bg-info',
                'text_class' => 'text-white'
            ],
            'BUENO' => [
                'color' => '#17a2b8',
                'bg_class' => 'bg-primary',
                'text_class' => 'text-white'
            ],
            'REGULAR' => [
                'color' => '#ffc107',
                'bg_class' => 'bg-warning',
                'text_class' => 'text-dark'
            ],
            'DEBE MEJORAR' => [
                'color' => '#dc3545',
                'bg_class' => 'bg-danger',
                'text_class' => 'text-white'
            ]
        ];
    }
    
    /**
     * Generar datos de prueba
     */
    private function getTestData(array $params)
    {
        // Datos de prueba basados en tu estructura JSON
        return [
            'report_data' => [
                [
                    'name' => 'Institución Educativa de Prueba',
                    'academic_years' => [
                        [
                            'name' => '2023-2024',
                            'courses' => [
                                [
                                    'course_info' => [
                                        'educational_level_order' => $params['educational_level_order'],
                                        'course_order' => $params['course_order'],
                                        'parallel_order' => $params['parallel_order'],
                                        'subjects' => [
                                            [
                                                'id' => 'def83f60-f732-4512-a64c-ecd575fc80b6',
                                                'name' => 'CIENCIAS NATURALES MEDIA',
                                                'subject_type' => 'Cuantitativa',
                                                'is_average' => true,
                                                'is_behavior' => false
                                            ],
                                            [
                                                'id' => 'f413664f-6a88-4c0f-8730-d9de0abf70bd',
                                                'name' => 'LENGUA Y LITERATURA MEDIA',
                                                'subject_type' => 'Cuantitativa',
                                                'is_average' => true,
                                                'is_behavior' => false
                                            ],
                                            [
                                                'id' => '90db0220-d666-4002-acd4-e88de56302a5',
                                                'name' => 'SABER AMAR MEDIA',
                                                'subject_type' => 'qualitative',
                                                'is_average' => false,
                                                'is_behavior' => false
                                            ],
                                            [
                                                'id' => '0cafc8e8-dc16-444f-80c9-5e00cc296a6d',
                                                'name' => 'ACOMPAÑAMIENTO EN EL AULA MEDIA',
                                                'subject_type' => 'qualitative',
                                                'is_average' => false,
                                                'is_behavior' => true
                                            ]
                                        ]
                                    ],
                                    'students' => [
                                        // Aquí puedes copiar tu estructura de datos de prueba completa
                                        // Incluyendo todas las materias (Cuantitativa y qualitative)
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];
    }


    // En el método processMatrixLetterData o generateReport, agrega:
private function organizeSubjectsByType($subjects)
{
    $organized = [
        'Cuantitativa' => [],
        'quantitative' => [],
        'qualitative' => [],
        'other' => []
    ];
    
    foreach ($subjects as $subjectId => $subject) {
        $type = $subject['type'] ?? 'other';
        
        if (isset($organized[$type])) {
            $organized[$type][$subjectId] = $subject['name'];
        } else {
            $organized['other'][$subjectId] = $subject['name'];
        }
    }
    
    // Filtrar tipos vacíos
    $organized = array_filter($organized, function($items) {
        return !empty($items);
    });
    
    return $organized;
}
}