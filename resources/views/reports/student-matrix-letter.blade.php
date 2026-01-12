<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Matricial en Letras</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            .container-fluid {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }
            body {
                font-size: 12px !important;
                line-height: 1.2 !important;
            }
            .table {
                font-size: 11px !important;
            }
            .table th, .table td {
                padding: 4px !important;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
            }
            .test-mode-badge {
                display: none !important;
            }
            .api-error-alert {
                display: none !important;
            }
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .report-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            margin-bottom: 20px;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,.1);
        }
        
        .institution-logo {
            max-height: 80px;
            max-width: 100%;
            filter: brightness(0) invert(1);
        }
        
        .student-photo {
            width: 80px;
            height: 80px;
            border: 3px solid #dee2e6;
            border-radius: 50%;
            background-color: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 24px;
            overflow: hidden;
        }
        
        .student-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .legend-item {
            display: inline-block;
            padding: 6px 12px;
            margin: 3px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
            color: white;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        
        .letter-grade {
            font-weight: bold;
            padding: 4px 8px;
            border-radius: 4px;
            text-align: center;
            display: inline-block;
            min-width: 100px;
            box-shadow: 0 1px 3px rgba(0,0,0,.1);
        }
        
        /* Clases para calificaciones en letras */
        .excelente {
            background-color: #28a745;
            color: white;
            border: 1px solid #218838;
        }
        
        .muy-bueno {
            background-color: #20c997;
            color: white;
            border: 1px solid #1ba87e;
        }
        
        .bueno {
            background-color: #17a2b8;
            color: white;
            border: 1px solid #138496;
        }
        
        .regular {
            background-color: #ffc107;
            color: #212529;
            border: 1px solid #e0a800;
        }
        
        .debe-mejorar {
            background-color: #dc3545;
            color: white;
            border: 1px solid #c82333;
        }
        
        .secondary {
            background-color: #6c757d;
            color: white;
            border: 1px solid #545b62;
        }
        
        .subject-header {
            background-color: #2c3e50;
            color: white;
            font-weight: bold;
            text-align: center;
            vertical-align: middle !important;
            writing-mode: vertical-lr;
            transform: rotate(180deg);
            height: 150px;
            white-space: nowrap;
            width: 40px;
            border: 1px solid #34495e;
        }
        
        .table-fixed {
            table-layout: fixed;
        }
        
        .student-name-cell {
            min-width: 180px;
            max-width: 180px;
            position: sticky;
            left: 0;
            background-color: white;
            z-index: 10;
            border-right: 2px solid #dee2e6;
        }
        
        .sticky-header {
            position: sticky;
            top: 0;
            background-color: #f8f9fa;
            z-index: 100;
            box-shadow: 0 2px 3px rgba(0,0,0,.1);
        }
        
        .summary-card {
            border-left: 5px solid #007bff;
            margin-bottom: 15px;
            transition: transform 0.2s;
        }
        
        .summary-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,.1);
        }
        
        .test-mode-badge {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            opacity: 0.9;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .api-error-alert {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1000;
            width: 90%;
            max-width: 600px;
        }
        
        .performance-chart {
            height: 120px;
            display: flex;
            align-items: flex-end;
            justify-content: space-around;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        
        .chart-bar {
            width: 30px;
            border-radius: 3px 3px 0 0;
            position: relative;
        }
        
        .chart-bar-label {
            position: absolute;
            bottom: -25px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
        
        .attendance-badge {
            font-size: 11px;
            padding: 3px 6px;
            border-radius: 3px;
        }
        
        .subject-stats {
            font-size: 12px;
        }
        
        .scrollable-table {
            max-height: 600px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 5px;
        }
        
        .hover-row:hover {
            background-color: #f8f9fa;
        }
        
        .print-only {
            display: none;
        }
        
        @media print {
            .print-only {
                display: block !important;
            }
            .subject-header {
                width: 35px !important;
                height: 120px !important;
                font-size: 10px !important;
            }
            .student-name-cell {
                min-width: 150px !important;
                max-width: 150px !important;
            }
        }
        /* Estilos simples */
.subject-header-simple {
    min-width: 80px;
    max-width: 100px;
    padding: 10px 5px !important;
    background: #f8f9fa !important;
    border: 1px solid #dee2e6;
}

.subject-header-simple:hover {
    background: #e9ecef !important;
}

.subject-name-vertical {
    writing-mode: vertical-lr;
    transform: rotate(180deg);
    text-align: center;
    font-size: 11px;
    font-weight: 600;
    line-height: 1.3;
    max-height: 150px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.subject-code-badge {
    position: absolute;
    bottom: 2px;
    right: 2px;
}

.subject-code-badge .badge {
    font-size: 8px;
    padding: 2px 4px;
}
        /* Estilos para la nueva estructura */
.vertical-text {
    height: 120px;
    writing-mode: vertical-lr;
    transform: rotate(180deg);
    text-align: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

.student-period-row:hover {
    background-color: #f1f8ff;
}

.final-grade {
    font-weight: bold;
}

.grade-container {
    cursor: help;
    transition: transform 0.2s;
}

.grade-container:hover {
    transform: scale(1.05);
}

.period-badge {
    background-color: #e9ecef;
    padding: 8px;
    border-radius: 5px;
    border-left: 4px solid #007bff;
}

.final-behavior {
    padding: 10px;
}

/* Estilos para el acordeón */
.accordion-button:not(.collapsed) {
    background-color: #e7f1ff;
    color: #0c63e4;
    box-shadow: inset 0 -1px 0 rgba(0,0,0,.125);
}

.accordion-button:focus {
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
}

/* Colores para filas de período */
.student-period-row:nth-child(odd) {
    background-color: #f8f9fa;
}

.student-period-row:nth-child(even) {
    background-color: #ffffff;
}

/* Mejoras para impresión */
@media print {
    .accordion-item {
        break-inside: avoid;
        page-break-inside: avoid;
    }
    
    .student-period-row {
        border: 1px solid #dee2e6 !important;
    }
    
    .table-success {
        background-color: #d1e7dd !important;
        -webkit-print-color-adjust: exact;
    }
    
    .table-primary {
        background-color: #cfe2ff !important;
        -webkit-print-color-adjust: exact;
    }
}
    </style>
</head>
<body>
    <!-- Alerta de error de API -->
    @if($is_api_error ?? false)
    <div class="api-error-alert alert alert-warning alert-dismissible fade show shadow-lg no-print" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong>Nota:</strong> La API no está respondiendo. Se están mostrando datos de prueba.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    
    <!-- Modo de prueba -->
    @if($is_test_mode ?? false)
    <div class="test-mode-badge no-print">
        <span class="badge bg-danger p-3 shadow-lg">
            <i class="fas fa-vial me-1"></i> MODO PRUEBA
        </span>
    </div>
    @endif
    
    @php
        // FUNCIONES HELPER EN LA VISTA
        function getLetterColorClass($letterGrade) {
            if (!$letterGrade || $letterGrade === 'N/E') {
                return 'secondary';
            }
            
            $letterGrade = strtoupper(trim($letterGrade));
            
            // Para calificaciones A, B, C, D
            if (str_starts_with($letterGrade, 'A')) return 'excelente';
            if (str_starts_with($letterGrade, 'B')) return 'bueno';
            if (str_starts_with($letterGrade, 'C')) return 'regular';
            if (str_starts_with($letterGrade, 'D')) return 'debe-mejorar';
            
            // Para calificaciones en texto
            if (str_contains($letterGrade, 'EXCELENTE')) return 'excelente';
            if (str_contains($letterGrade, 'MUY BUENO')) return 'muy-bueno';
            if (str_contains($letterGrade, 'BUENO')) return 'bueno';
            if (str_contains($letterGrade, 'REGULAR')) return 'regular';
            if (str_contains($letterGrade, 'DEBE MEJORAR')) return 'debe-mejorar';
            
            return 'secondary';
        }
        
        function getBehaviorColorClass($behaviorLegend) {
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
    @endphp
    
    <div class="container-fluid p-4">
        <!-- Encabezado del reporte -->
        <div class="report-header">
            <div class="row align-items-center">
                <div class="col-md-2 text-center">
                    <div class="institution-logo-placeholder">
                        <div class="student-photo mx-auto">
                            <i class="fas fa-school"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8 text-center">
                    <h1 class="mb-3">
                        <i class="fas fa-font me-2"></i>REPORTE MATRICIAL EN LETRAS
                    </h1>
                    <h4 class="mb-2">{{ $metadata['institution_name'] ?? 'Institución Educativa' }}</h4>
                    <h5 class="mb-3">
                        {{ $metadata['academic_year'] ?? 'Año Académico' }} | {{ $metadata['class_info'] ?? '' }}
                    </h5>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="small">
                                <i class="fas fa-users me-1"></i>
                                <strong>Estudiantes:</strong> {{ $metadata['total_students'] ?? 0 }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="small">
                                <i class="fas fa-book me-1"></i>
                                <strong>Materias:</strong> {{ $metadata['total_subjects'] ?? 0 }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="small">
                                <i class="fas fa-calendar me-1"></i>
                                <strong>Generado:</strong> {{ $metadata['generated_at'] ?? date('d/m/Y H:i:s') }}
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-2 text-center">
                    <div class="small opacity-75">
                        <div>Reporte Académico</div>
                        <div>Calificaciones en Letras</div>
                        <div class="mt-2 no-print">
                            <button onclick="window.print()" class="btn btn-sm btn-light">
                                <i class="fas fa-print me-1"></i>Imprimir
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Controles de impresión -->
        <div class="row mb-4 no-print">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-print text-primary me-2"></i>Controles del Reporte
                                </h5>
                                <p class="text-muted mb-0 small">Gestione la visualización e impresión del reporte</p>
                            </div>
                            <div>
                                <button onclick="window.print()" class="btn btn-primary me-2">
                                    <i class="fas fa-print me-2"></i>Imprimir Reporte
                                </button>
                                <button onclick="window.history.back()" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Volver
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Leyenda de calificaciones -->
        @if($use_behavior_legend ?? true)
        <div class="row mb-4">
            <div class="col-12">
                <div class="card summary-card">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-legend text-primary me-2"></i>Leyenda de Calificaciones en Letras
                        </h5>
                        <span class="badge bg-primary">{{ count($behavior_legends ?? []) }} niveles</span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($behavior_legends ?? [] as $legend => $data)
                            <div class="col-md-2 col-sm-4 col-6 mb-3">
                                <div class="text-center">
                                    <div class="legend-item mb-2" style="background-color: {{ $data['color'] ?? '#6c757d' }}">
                                        {{ $legend }}
                                    </div>
                                    <div class="small text-muted">
                                        {{ number_format($data['min'] ?? 0, 1) }} - {{ number_format($data['max'] ?? 0, 1) }}
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        <div class="mt-3 small text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            Las calificaciones se convierten a letras según la escala estándar
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
        
        <!-- Resumen general -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card summary-card">
                    <div class="card-body">
                        <h6 class="card-title text-muted">
                            <i class="fas fa-users me-2"></i>Total Estudiantes
                        </h6>
                        <h2 class="text-primary">{{ $metadata['total_students'] ?? 0 }}</h2>
                        <div class="small text-muted">
                            @if($summaryData['performance']['excelente'] ?? 0 > 0)
                                {{ $summaryData['performance']['excelente'] ?? 0 }} Excelente
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card summary-card">
                    <div class="card-body">
                        <h6 class="card-title text-muted">
                            <i class="fas fa-book me-2"></i>Total Materias
                        </h6>
                        <h2 class="text-primary">{{ $metadata['total_subjects'] ?? 0 }}</h2>
                        <div class="small text-muted">
                            Evaluadas en letras
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card summary-card">
                    <div class="card-body">
                        <h6 class="card-title text-muted">
                            <i class="fas fa-chart-bar me-2"></i>Rendimiento General
                        </h6>
                        <div class="performance-chart mt-2">
                            @php
                                $performanceKeys = ['excelente', 'muy_bueno', 'bueno', 'regular', 'debe_mejorar'];
                                $maxCount = max(array_values($summaryData['performance'] ?? [])) ?: 1;
                            @endphp
                            
                            @foreach($performanceKeys as $key)
                                @php
                                    $count = $summaryData['performance'][$key] ?? 0;
                                    $height = $maxCount > 0 ? ($count / $maxCount * 80) : 0;
                                    $legend = strtoupper(str_replace('_', ' ', $key));
                                    $color = $behavior_legends[$legend]['color'] ?? '#007bff';
                                @endphp
                                <div class="chart-bar" style="height: {{ $height }}px; background-color: {{ $color }};">
                                    <div class="chart-bar-label">{{ $count }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card summary-card">
                    <div class="card-body">
                        <h6 class="card-title text-muted">
                            <i class="fas fa-calendar-check me-2"></i>Promedio Asistencia
                        </h6>
                        @php
                            $totalAttendance = 0;
                            $totalStudents = 0;
                            foreach ($matrixData as $student) {
                                $days = $student['attendance']['days'] ?? 180;
                                $justified = $student['attendance']['justified_absences'] ?? 0;
                                $unjustified = $student['attendance']['unjustified_absences'] ?? 0;
                                $attended = $days - ($justified + $unjustified);
                                
                                if ($days > 0) {
                                    $totalAttendance += ($attended / $days) * 100;
                                    $totalStudents++;
                                }
                            }
                            $averageAttendance = $totalStudents > 0 ? round($totalAttendance / $totalStudents, 1) : 0;
                        @endphp
                        <h2 class="text-primary">{{ $averageAttendance }}%</h2>
                        <div class="small text-muted">
                            Asistencia promedio del grupo
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Matriz principal -->
        
        <!-- Matriz principal con períodos en filas -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-table text-primary me-2"></i>Reporte por Período - Vista Expandida
                </h5>
                <span class="badge bg-info">
                    {{ count($summaryData['periods'] ?? []) }} períodos por estudiante
                </span>
            </div>
            <div class="card-body p-0">
                <div class="scrollable-table">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="sticky-header">
                            <tr>
                                <th class="student-name-cell bg-light text-center" style="width: 50px;">N°</th>
                                <th class="student-name-cell bg-light" style="min-width: 200px;">ESTUDIANTE</th>
                                <th class="bg-light text-center" style="min-width: 120px;">PERÍODO</th>
                                
                               <!-- Columnas para cada materia - Sin abreviaturas -->
@foreach($summaryData['subjects'] ?? [] as $subjectId => $subject)
<th class="bg-light text-center subject-header-simple" 
    data-bs-toggle="tooltip" 
    title="{{ $subject['name'] }}">
    <div class="subject-header-simple-content">
        <div class="subject-name-vertical">
            {{ $subject['name'] }}
        </div>
        @if($subject['code'] ?? false)
        <div class="subject-code-badge">
            <span class="badge bg-secondary">{{ $subject['code'] }}</span>
        </div>
        @endif
    </div>
</th>
@endforeach
                                
                                <th class="bg-light text-center" style="min-width: 100px;">PROM. PERÍODO</th>
                                <th class="bg-light text-center" style="min-width: 120px;">COMPORTAMIENTO</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($matrixData ?? [] as $studentId => $student)
                                <!-- Encabezado del estudiante -->
                                <tr class="table-primary">
                                    <td class="text-center fw-bold align-middle" rowspan="{{ count($summaryData['periods'] ?? []) + 1 }}">
                                        {{ $loop->iteration }}
                                    </td>
                                    <td class="align-middle" rowspan="{{ count($summaryData['periods'] ?? []) + 1 }}">
                                        <div class="d-flex align-items-center">
                                            <div class="student-photo me-3" style="width: 60px; height: 60px;">
                                                @if($student['info']['photo'])
                                                    <img src="{{ $student['info']['photo'] }}" 
                                                         alt="{{ $student['info']['name'] }}" 
                                                         class="rounded-circle">
                                                @else
                                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                                         style="width: 60px; height: 60px;">
                                                        <i class="fas fa-user fa-lg"></i>
                                                    </div>
                                                @endif
                                            </div>
                                            <div>
                                                <h6 class="mb-1 fw-bold">{{ $student['info']['name'] }}</h6>
                                                <p class="mb-1 small text-muted">
                                                    <i class="fas fa-id-card me-1"></i>{{ $student['info']['code'] }}
                                                </p>
                                                <p class="mb-0 small text-muted">
                                                    <i class="fas fa-envelope me-1"></i>{{ $student['info']['email'] ?? 'Sin email' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                
                                <!-- Filas para cada período del estudiante -->
                                @foreach($summaryData['periods'] ?? [] as $periodId => $period)
                                <tr class="student-period-row hover-row">
                                    <td class="text-center align-middle fw-bold">
                                        <div class="period-badge">
                                            {{ $period['name'] }}
                                            <br>
                                            <small class="text-muted">Período {{ $loop->iteration }}</small>
                                        </div>
                                    </td>
                                    
                                    <!-- Calificaciones por materia para este período -->
                                    @foreach($summaryData['subjects'] ?? [] as $subjectId => $subject)
                                        @php
                                            $subjectData = $student['subjects'][$subjectId] ?? null;
                                            $periodData = $subjectData['periods'][$periodId] ?? null;
                                            $periodLetterGrade = $periodData['letter_grade'] ?? 'N/E';
                                            $periodGrade = $periodData['grade'] ?? 0;
                                            $colorClass = getLetterColorClass($periodLetterGrade);
                                            
                                            // Calcular total AP + ET
                                            $totalPoints = ($periodData['ap'] ?? 0) + ($periodData['et'] ?? 0);
                                        @endphp
                                        
                                        <td class="text-center align-middle">
                                            @if($periodData && $periodLetterGrade !== 'N/E')
                                            <div class="grade-container position-relative"
                                                 data-bs-toggle="tooltip"
                                                 data-bs-html="true"
                                                 title="
                                                 <strong>{{ $period['name'] }} - {{ $subject['name'] }}</strong><br>
                                                 Calificación: {{ $periodGrade }}<br>
                                                 AP: {{ $periodData['ap'] ?? 0 }} | ET: {{ $periodData['et'] ?? 0 }}<br>
                                                 70%: {{ $periodData['average70'] ?? 0 }} | 30%: {{ $periodData['average30'] ?? 0 }}
                                                 ">
                                                <div class="letter-grade {{ $colorClass }} mx-auto">
                                                    {{ $periodLetterGrade }}
                                                </div>
                                                <div class="small mt-1">
                                                    {{ number_format($periodGrade, 1) }}
                                                    @if($totalPoints > 0)
                                                    <span class="badge bg-info rounded-pill ms-1">
                                                        {{ $totalPoints }}
                                                    </span>
                                                    @endif
                                                </div>
                                            </div>
                                            @else
                                            <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    
                                    <!-- Promedio del período -->
                                    <td class="text-center align-middle bg-light">
                                        @if(isset($student['period_averages'][$periodId]))
                                            @php
                                                $periodAvg = $student['period_averages'][$periodId]['average'] ?? 0;
                                                $periodLetter = $student['period_averages'][$periodId]['letter_grade'] ?? 'N/E';
                                                $periodColor = getLetterColorClass($periodLetter);
                                            @endphp
                                            <div class="fw-bold fs-5 text-primary">
                                                {{ number_format($periodAvg, 1) }}
                                            </div>
                                            <div class="letter-grade {{ $periodColor }} mx-auto mt-1">
                                                {{ $periodLetter }}
                                            </div>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    
                                    <!-- Comportamiento del período -->
                                    <td class="text-center align-middle">
                                        @if(isset($periodData) && isset($periodData['behavior_legend']))
                                            <span class="badge {{ getBehaviorColorClass($periodData['behavior_legend']) }} p-2">
                                                {{ $periodData['behavior_legend'] }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                                
                                <!-- Fila de resumen final del estudiante -->
                                <tr class="table-success">
                                    <td class="text-center align-middle fw-bold">
                                       
                                    </td>
                                    <td class="text-center align-middle fw-bold">
                                       
                                    </td>
                                    <td class="text-center align-middle fw-bold">
                                        <i class="fas fa-chart-line me-1"></i>PROM. FINAL
                                    </td>
                                    
                                    <!-- Promedios finales por materia -->
                                    @foreach($summaryData['subjects'] ?? [] as $subjectId => $subject)
                                        @php
                                            $subjectData = $student['subjects'][$subjectId] ?? null;
                                            $finalGrade = $subjectData['average_value'] ?? 0;
                                            $finalLetter = $subjectData['letter_grade'] ?? 'N/E';
                                            $finalColor = getLetterColorClass($finalLetter);
                                        @endphp
                                        
                                        <td class="text-center align-middle">
                                            @if($subjectData)
                                            <div class="final-grade">
                                                <div class="letter-grade {{ $finalColor }} mx-auto fw-bold">
                                                    {{ $finalLetter }}
                                                </div>
                                                <div class="small mt-1">
                                                    {{ number_format($finalGrade, 1) }}
                                                </div>
                                            </div>
                                            @else
                                            <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    
                                    <!-- Promedio general final -->
                                    <td class="text-center align-middle bg-warning">
                                        <div class="display-6 fw-bold text-primary">
                                            {{ number_format($student['overall_average'] ?? 0, 1) }}
                                        </div>
                                        <div class="letter-grade {{ getLetterColorClass($student['overall_letter_grade'] ?? '') }} mx-auto mt-2">
                                            {{ $student['overall_letter_grade'] ?? 'N/E' }}
                                        </div>
                                    </td>
                                    
                                    <!-- Comportamiento final -->
                                    <td class="text-center align-middle">
                                        <div class="final-behavior">
                                            <span class="badge {{ getBehaviorColorClass($student['overall_behavior_legend'] ?? '') }} p-3 fs-6">
                                                <i class="fas fa-user-check me-2"></i>
                                                {{ $student['overall_behavior_legend'] ?? 'N/E' }}
                                            </span>
                                            <div class="small mt-2">
                                                @if($student['color_class'] == 'bg-success')
                                                    <i class="fas fa-trophy text-success me-1"></i> Excelente
                                                @elseif($student['color_class'] == 'bg-info')
                                                    <i class="fas fa-thumbs-up text-info me-1"></i> Bueno
                                                @elseif($student['color_class'] == 'bg-warning')
                                                    <i class="fas fa-exclamation-triangle text-warning me-1"></i> Regular
                                                @elseif($student['color_class'] == 'bg-danger')
                                                    <i class="fas fa-exclamation-circle text-danger me-1"></i> Necesita mejorar
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                
                                <!-- Separador entre estudiantes -->
                                <tr>
                                    <td colspan="{{ 3 + count($summaryData['subjects'] ?? []) + 2 }}" 
                                        style="height: 10px; background-color: #f8f9fa;"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Vista Resumida por Estudiante -->
<!--
<div class="row mt-4 no-print">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0">
                    <i class="fas fa-user-graduate text-primary me-2"></i>Resumen Individual por Estudiante
                </h5>
            </div>
            <div class="card-body">
                <div class="accordion" id="studentsAccordion">
                    @foreach($matrixData ?? [] as $studentId => $student)
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" 
                                    data-bs-toggle="collapse" 
                                    data-bs-target="#student{{ $loop->index }}">
                                <div class="d-flex align-items-center w-100">
                                    <div class="student-photo me-3" style="width: 40px; height: 40px;">
                                        @if($student['info']['photo'])
                                            <img src="{{ $student['info']['photo'] }}" 
                                                 alt="{{ $student['info']['name'] }}" 
                                                 class="rounded-circle">
                                        @else
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                                 style="width: 40px; height: 40px;">
                                                <i class="fas fa-user"></i>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="flex-grow-1">
                                        <strong>{{ $student['info']['name'] }}</strong>
                                        <small class="text-muted ms-2">({{ $student['info']['code'] }})</small>
                                    </div>
                                    <div class="ms-auto">
                                        <span class="badge bg-primary me-2">
                                            Promedio: {{ number_format($student['overall_average'] ?? 0, 1) }}
                                        </span>
                                        <span class="badge {{ getBehaviorColorClass($student['overall_behavior_legend'] ?? '') }}">
                                            {{ $student['overall_behavior_legend'] ?? 'N/E' }}
                                        </span>
                                    </div>
                                </div>
                            </button>
                        </h2>
                        <div id="student{{ $loop->index }}" class="accordion-collapse collapse" 
                             data-bs-parent="#studentsAccordion">
                            <div class="accordion-body">
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Período</th>
                                                @foreach($summaryData['subjects'] ?? [] as $subjectId => $subject)
                                                <th class="text-center">{{ $subject['name'] }}</th>
                                                @endforeach
                                                <th class="text-center">Promedio</th>
                                                <th class="text-center">Comportamiento</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($summaryData['periods'] ?? [] as $periodId => $period)
                                            <tr>
                                                <td class="fw-bold">{{ $period['name'] }}</td>
                                                
                                                @foreach($summaryData['subjects'] ?? [] as $subjectId => $subject)
                                                    @php
                                                        $subjectData = $student['subjects'][$subjectId] ?? null;
                                                        $periodData = $subjectData['periods'][$periodId] ?? null;
                                                        $periodLetterGrade = $periodData['letter_grade'] ?? 'N/E';
                                                        $periodGrade = $periodData['grade'] ?? 0;
                                                        $colorClass = getLetterColorClass($periodLetterGrade);
                                                    @endphp
                                                    
                                                    <td class="text-center">
                                                        @if($periodLetterGrade !== 'N/E')
                                                        <span class="badge {{ $colorClass }} p-1">
                                                            {{ $periodLetterGrade }}
                                                            <small class="ms-1">{{ number_format($periodGrade, 1) }}</small>
                                                        </span>
                                                        @else
                                                        <span class="text-muted">-</span>
                                                        @endif
                                                    </td>
                                                @endforeach
                                                
                                                <td class="text-center fw-bold">
                                                    @if(isset($student['period_averages'][$periodId]))
                                                    {{ number_format($student['period_averages'][$periodId]['average'] ?? 0, 1) }}
                                                    @else
                                                    <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                
                                                <td class="text-center">
                                                    @if(isset($periodData) && isset($periodData['behavior_legend']))
                                                    <small class="badge bg-secondary">
                                                        {{ $periodData['behavior_legend'] }}
                                                    </small>
                                                    @else
                                                    <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            @endforeach
                                            
                                           
                                            <tr class="table-success">
                                                <td class="fw-bold">PROMEDIO FINAL</td>
                                                
                                                @foreach($summaryData['subjects'] ?? [] as $subjectId => $subject)
                                                    @php
                                                        $subjectData = $student['subjects'][$subjectId] ?? null;
                                                        $finalLetter = $subjectData['letter_grade'] ?? 'N/E';
                                                        $finalGrade = $subjectData['average_value'] ?? 0;
                                                        $finalColor = getLetterColorClass($finalLetter);
                                                    @endphp
                                                    
                                                    <td class="text-center">
                                                        <span class="badge {{ $finalColor }} p-1">
                                                            {{ $finalLetter }}
                                                            <small class="ms-1">{{ number_format($finalGrade, 1) }}</small>
                                                        </span>
                                                    </td>
                                                @endforeach
                                                
                                                <td class="text-center fw-bold fs-5">
                                                    {{ number_format($student['overall_average'] ?? 0, 1) }}
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge {{ getBehaviorColorClass($student['overall_behavior_legend'] ?? '') }}">
                                                        {{ $student['overall_behavior_legend'] ?? 'N/E' }}
                                                    </span>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
-->
        <!-- Estadísticas por materia -->
        @if(count($summaryData['subject_stats'] ?? []) > 0)
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-pie text-primary me-2"></i>Estadísticas por Materia
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($summaryData['subject_stats'] ?? [] as $subjectId => $stats)
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <h6 class="card-title">{{ $stats['name'] }}</h6>
                                        <div class="subject-stats">
                                            <div class="mb-2">
                                                <small class="text-muted">Distribución de calificaciones:</small>
                                            </div>
                                            @if(isset($stats['distribution']) && count($stats['distribution']) > 0)
                                                @foreach($stats['distribution'] as $letter => $count)
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span class="letter-grade {{ getLetterColorClass($letter) }}" style="padding: 2px 6px; font-size: 10px;">
                                                        {{ $letter }}
                                                    </span>
                                                    <span class="fw-bold">{{ $count }}</span>
                                                </div>
                                                @endforeach
                                            @else
                                                <div class="text-muted small">Sin datos disponibles</div>
                                            @endif
                                            @if(isset($stats['most_common']))
                                            <div class="mt-3 pt-2 border-top">
                                                <small class="text-muted">Calificación más común:</small>
                                                <div class="letter-grade {{ getLetterColorClass($stats['most_common']) }} mt-1">
                                                    {{ $stats['most_common'] }}
                                                </div>
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
        
        <!-- Insumos educativos -->
        @if($include_educational_inputs ?? false)
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-graduation-cap text-primary me-2"></i>Insumos Educativos
                        </h5>
                        <span class="badge bg-info">Recomendaciones</span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="card h-100 border-success">
                                    <div class="card-header bg-success text-white">
                                        <h6 class="mb-0">
                                            <i class="fas fa-check-circle me-2"></i>Fortalezas del Grupo
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <ul class="list-group list-group-flush">
                                            <li class="list-group-item">Participación activa en clases teóricas</li>
                                            <li class="list-group-item">Trabajo colaborativo efectivo en proyectos</li>
                                            <li class="list-group-item">Responsabilidad en la entrega de tareas</li>
                                            <li class="list-group-item">Interés en actividades extracurriculares</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card h-100 border-warning">
                                    <div class="card-header bg-warning text-dark">
                                        <h6 class="mb-0">
                                            <i class="fas fa-exclamation-triangle me-2"></i>Áreas de Mejora
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <ul class="list-group list-group-flush">
                                            <li class="list-group-item">Comprensión lectora y análisis crítico</li>
                                            <li class="list-group-item">Resolución de problemas matemáticos complejos</li>
                                            <li class="list-group-item">Expresión oral en presentaciones</li>
                                            <li class="list-group-item">Manejo del tiempo en evaluaciones</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card h-100 border-info">
                                    <div class="card-header bg-info text-white">
                                        <h6 class="mb-0">
                                            <i class="fas fa-lightbulb me-2"></i>Recomendaciones
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <ul class="list-group list-group-flush">
                                            <li class="list-group-item">Reforzar hábitos de estudio diario</li>
                                            <li class="list-group-item">Fomentar la lectura comprensiva</li>
                                            <li class="list-group-item">Implementar tutorías personalizadas</li>
                                            <li class="list-group-item">Promover actividades de refuerzo</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
        
        <!-- Firma y sello -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <div class="signature-placeholder mb-3" style="border-bottom: 2px solid #000; width: 250px; height: 60px; margin: 0 auto;"></div>
                                <strong>Docente Titular</strong><br>
                                <small class="text-muted">Firma y Sello</small>
                            </div>
                            <div class="col-md-4 text-center">
                                <div class="signature-placeholder mb-3" style="border-bottom: 2px solid #000; width: 250px; height: 60px; margin: 0 auto;"></div>
                                <strong>Coordinador Académico</strong><br>
                                <small class="text-muted">Firma y Sello</small>
                            </div>
                            <div class="col-md-4 text-center">
                                <div class="signature-placeholder mb-3" style="border-bottom: 2px solid #000; width: 250px; height: 60px; margin: 0 auto;"></div>
                                <strong>Rector/Director</strong><br>
                                <small class="text-muted">Firma y Sello</small>
                            </div>
                        </div>
                        <div class="text-center mt-4">
                            <p class="text-muted small">
                                Este reporte fue generado el {{ date('d/m/Y H:i:s') }} y es válido por 30 días a partir de su emisión.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Pie de página -->
        <div class="row mt-3 no-print">
            <div class="col-12">
                <div class="text-center">
                    <p class="text-muted small">
                        Reporte Matricial en Letras | 
                        Generado automáticamente por el Sistema Académico | 
                        <button onclick="window.print()" class="btn btn-sm btn-link">
                            <i class="fas fa-print me-1"></i>Imprimir
                        </button> | 
                        <button onclick="window.scrollTo(0,0)" class="btn btn-sm btn-link">
                            <i class="fas fa-arrow-up me-1"></i>Subir
                        </button>
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Información para impresión -->
        <div class="print-only">
            <div class="text-center mt-4">
                <hr>
                <p class="small text-muted">
                    Página <span class="page-number"></span> - 
                    Reporte generado por: Sistema Académico - 
                    {{ $metadata['institution_name'] ?? '' }}
                </p>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
 // Tooltips para las calificaciones
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl, {
            placement: 'top',
            html: true
        });
    });
    
    // Ajustar altura de encabezados verticales
    const verticalTexts = document.querySelectorAll('.vertical-text');
    verticalTexts.forEach(el => {
        const parentHeight = el.parentElement.offsetHeight;
        el.style.height = Math.max(100, parentHeight - 20) + 'px';
    });
    
    // Alternar vista entre expandida y compacta
    const toggleViewBtn = document.getElementById('toggleView');
    if (toggleViewBtn) {
        toggleViewBtn.addEventListener('click', function() {
            const accordion = document.getElementById('studentsAccordion');
            const table = document.querySelector('.scrollable-table');
            
            if (accordion.classList.contains('d-none')) {
                accordion.classList.remove('d-none');
                table.classList.add('d-none');
                this.innerHTML = '<i class="fas fa-table me-2"></i>Ver Vista Tabla';
            } else {
                accordion.classList.add('d-none');
                table.classList.remove('d-none');
                this.innerHTML = '<i class="fas fa-user me-2"></i>Ver Vista Individual';
            }
        });
    }


            // Ajustar altura de encabezados de materias
            const subjectHeaders = document.querySelectorAll('.subject-header');
            if (subjectHeaders.length > 0) {
                const maxHeight = Math.max(...Array.from(subjectHeaders).map(h => h.scrollHeight));
                subjectHeaders.forEach(header => {
                    header.style.height = (maxHeight + 20) + 'px';
                });
            }
            
            // Configurar impresión
            const printBtn = document.querySelector('button[onclick="window.print()"]');
            if (printBtn) {
                printBtn.addEventListener('click', function() {
                    // Antes de imprimir, ajustar algunas cosas
                    document.querySelectorAll('.no-print').forEach(el => {
                        el.style.display = 'none';
                    });
                    document.querySelectorAll('.print-only').forEach(el => {
                        el.style.display = 'block';
                    });
                    
                    // Agregar número de página
                    const pageNumbers = document.querySelectorAll('.page-number');
                    pageNumbers.forEach(el => {
                        el.textContent = '1';
                    });
                    
                    window.print();
                    
                    // Después de imprimir, restaurar
                    setTimeout(() => {
                        document.querySelectorAll('.no-print').forEach(el => {
                            el.style.display = '';
                        });
                        document.querySelectorAll('.print-only').forEach(el => {
                            el.style.display = 'none';
                        });
                    }, 100);
                });
            }
            
            // Agregar tooltips a las materias
            document.querySelectorAll('.subject-header').forEach(header => {
                header.setAttribute('data-bs-toggle', 'tooltip');
                header.setAttribute('data-bs-placement', 'top');
                header.setAttribute('title', header.getAttribute('title') || 'Materia');
            });
            
            // Inicializar tooltips de Bootstrap
            if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl);
                });
            }
            
            // Mejorar la experiencia de desplazamiento
            const tableContainer = document.querySelector('.scrollable-table');
            if (tableContainer) {
                tableContainer.addEventListener('scroll', function() {
                    const leftCells = document.querySelectorAll('.student-name-cell');
                    leftCells.forEach(cell => {
                        cell.style.transform = `translateX(${this.scrollLeft}px)`;
                    });
                });
            }
            
            // Mostrar información de parámetros en consola para debug
            console.log('Datos del reporte:', {
                totalEstudiantes: {{ $metadata['total_students'] ?? 0 }},
                totalMaterias: {{ $metadata['total_subjects'] ?? 0 }},
                modoPrueba: {{ $is_test_mode ? 'true' : 'false' }},
                errorAPI: {{ $is_api_error ? 'true' : 'false' }},
                datosEstudiantes: {{ count($matrixData ?? []) }}
            });
            
            // Depuración adicional: mostrar datos de un estudiante
            @if(isset($matrixData) && count($matrixData) > 0)
                const primerEstudiante = @json(reset($matrixData));
                console.log('Datos del primer estudiante:', primerEstudiante);
            @endif
        });
        
        // Función para alternar vista compacta
        function toggleCompactView() {
            const table = document.querySelector('.table');
            const cards = document.querySelectorAll('.card');
            
            if (table) {
                table.classList.toggle('table-sm');
            }
            
            cards.forEach(card => {
                card.classList.toggle('shadow-none');
            });
            
            alert('Vista compacta ' + (table.classList.contains('table-sm') ? 'activada' : 'desactivada'));
        }
    </script>
</body>
</html>