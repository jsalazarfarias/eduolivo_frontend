<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Matricial en Letras</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Librerías para PDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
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
            .pdf-export-section {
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
        
        /* Estilos para tipos de materias */
        .subject-type-header {
            position: sticky;
            left: 0;
            z-index: 5;
        }
        
        .subject-type-quantitative {
            background-color: #e3f2fd !important;
            border-left: 4px solid #2196f3 !important;
        }
        
        .subject-type-qualitative {
            background-color: #f3e5f5 !important;
            border-left: 4px solid #9c27b0 !important;
        }
        
        .subject-type-other {
            background-color: #fff3e0 !important;
            border-left: 4px solid #ff9800 !important;
        }
        
        .subject-type-badge {
            font-size: 9px;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: bold;
        }
        
        .badge-quantitative {
            background-color: rgba(33, 150, 243, 0.1);
            color: #1565c0;
            border: 1px solid rgba(33, 150, 243, 0.3);
        }
        
        .badge-qualitative {
            background-color: rgba(156, 39, 176, 0.1);
            color: #7b1fa2;
            border: 1px solid rgba(156, 39, 176, 0.3);
        }
        
        .badge-behavior {
            background-color: rgba(255, 193, 7, 0.1);
            color: #856404;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }
        
        /* Estilos para filas de materias por tipo */
        .subject-row-quantitative:nth-child(even) {
            background-color: #f8fdff !important;
        }
        
        .subject-row-quantitative:nth-child(odd) {
            background-color: #f0f9ff !important;
        }
        
        .subject-row-qualitative:nth-child(even) {
            background-color: #fdf7ff !important;
        }
        
        .subject-row-qualitative:nth-child(odd) {
            background-color: #f9f0ff !important;
        }
        
        .subject-row-behavior:nth-child(even) {
            background-color: #fffdf6 !important;
        }
        
        .subject-row-behavior:nth-child(odd) {
            background-color: #fff9e6 !important;
        }

        @media print {
            .print-only {
                display: block !important;
            }
            .student-name-cell {
                min-width: 150px !important;
                max-width: 150px !important;
            }
            .subject-type-header {
                break-inside: avoid;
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

        /* Estilos para el acordeón */
        .accordion-button:not(.collapsed) {
            background-color: #e7f1ff;
            color: #0c63e4;
            box-shadow: inset 0 -1px 0 rgba(0,0,0,.125);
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
        
        /* Botón PDF simplificado */
        .pdf-btn {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            font-weight: bold;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .pdf-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(220, 53, 69, 0.3);
            background: linear-gradient(135deg, #c82333 0%, #b21f2d 100%);
        }
        
        .pdf-btn:active {
            transform: translateY(0);
        }
        
        /* Botón flotante */
        .floating-pdf-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1050;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            border: none;
            color: white;
        }
        
        .floating-pdf-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(0,0,0,0.3);
        }
        
        @media (max-width: 768px) {
            .scrollable-table {
                max-height: 400px;
            }
            
            .subject-header-simple {
                min-width: 60px;
                max-width: 70px;
            }
            
            .student-name-cell {
                min-width: 120px;
                max-width: 120px;
            }
            
            .floating-pdf-btn {
                bottom: 20px;
                right: 20px;
                width: 50px;
                height: 50px;
                font-size: 20px;
            }
            /* Añade estos estilos al CSS existente */

/* Contenedor principal sin scroll */
.scrollable-table {
    max-height: 600px;
    overflow-y: auto;
    overflow-x: hidden; /* Elimina scroll horizontal */
    border: 1px solid #dee2e6;
    border-radius: 5px;
    width: 100%;
}

/* Tabla ajustable */
#mainReportTable {
    width: 100%;
    table-layout: fixed; /* Fija el layout para mejor control */
    min-width: 100%; /* Asegura que ocupe todo el ancho */
}

/* Ajuste de columnas de estudiantes */
.student-name-cell {
    min-width: 150px;
    max-width: 150px;
    position: sticky;
    left: 0;
    background-color: white;
    z-index: 10;
    border-right: 2px solid #dee2e6;
}

/* Encabezados de materias compactos */
.subject-header-simple {
    min-width: 40px !important; /* Reduce el ancho */
    max-width: 50px !important;
    width: 50px;
    padding: 5px !important;
    background: #f8f9fa !important;
    border: 1px solid #dee2e6;
}

/* Texto vertical más compacto */
.subject-name-vertical {
    writing-mode: vertical-lr;
    transform: rotate(180deg);
    text-align: center;
    font-size: 10px !important; /* Reduce tamaño */
    font-weight: 600;
    line-height: 1.2;
    max-height: 120px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    padding: 2px 0;
}

/* Celdas de calificaciones compactas */
.pdf-grade-cell {
    min-width: 45px;
    max-width: 45px;
    width: 45px;
    padding: 4px !important;
}

/* Letras de calificación más pequeñas */
.letter-grade {
    font-weight: bold;
    padding: 2px 4px !important; /* Reduce padding */
    border-radius: 3px;
    text-align: center;
    display: inline-block;
    min-width: 40px !important; /* Reduce ancho */
    max-width: 40px;
    font-size: 10px !important; /* Reduce tamaño de fuente */
    line-height: 1.2;
}

/* Celdas de período y promedio */
td.text-center.align-middle {
    min-width: 60px;
    max-width: 80px;
    padding: 6px !important;
}

/* Badge de período más pequeño */
.period-badge {
    background-color: #e9ecef;
    padding: 4px 6px !important; /* Reduce padding */
    border-radius: 4px;
    border-left: 3px solid #007bff;
    font-size: 11px !important;
    line-height: 1.2;
}

/* Para tablas en móviles */
@media (max-width: 768px) {
    .student-name-cell {
        min-width: 120px;
        max-width: 120px;
    }
    
    .subject-header-simple {
        min-width: 35px !important;
        max-width: 40px !important;
        width: 40px;
    }
    
    .subject-name-vertical {
        font-size: 9px !important;
        max-height: 100px;
    }
    
    .pdf-grade-cell {
        min-width: 40px;
        max-width: 40px;
        width: 40px;
    }
    
    .letter-grade {
        min-width: 35px !important;
        font-size: 9px !important;
        padding: 1px 3px !important;
    }
    
    .scrollable-table {
        max-height: 500px;
    }
}

/* Para impresión */
@media print {
    .scrollable-table {
        overflow-x: visible !important;
        max-height: none !important;
        border: none !important;
    }
    
    #mainReportTable {
        width: 100% !important;
        table-layout: auto !important;
    }
    
    .subject-header-simple {
        min-width: 35px !important;
        max-width: 40px !important;
    }
    
    .student-name-cell {
        min-width: 120px !important;
    }
}

/* Evitar que las filas se rompan */
.student-period-row {
    page-break-inside: avoid;
    break-inside: avoid;
}

/* Ajustar el contenedor de la card */
.card-body.p-0 {
    overflow: hidden; /* Previene desbordamiento */
}
        }
        .subject-name-vertical-multiline {
    writing-mode: vertical-lr;
    transform: rotate(180deg);
    text-align: center;
    font-size: 9px;
    line-height: 1.1;
    height: 120px;
    width: 40px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    word-break: break-word;
    white-space: normal;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 3; /* Máximo 3 líneas */
    -webkit-box-orient: vertical;
}

/* Para navegadores modernos */
@supports (writing-mode: sideways-lr) {
    .subject-name-vertical-multiline {
        writing-mode: sideways-lr;
        transform: none;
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
  
    // FUNCIONES HELPER EN LA VISTA
    function getLetterColorClass($letterGrade) {
        if (!$letterGrade || $letterGrade === 'N/E') {
            return 'secondary';
        }
        
        $letterGrade = strtoupper(trim($letterGrade));
        
        if (str_starts_with($letterGrade, 'A')) return 'excelente';
        if (str_starts_with($letterGrade, 'B')) return 'bueno';
        if (str_starts_with($letterGrade, 'C')) return 'regular';
        if (str_starts_with($letterGrade, 'D')) return 'debe-mejorar';
        
        if (str_contains($letterGrade, 'EXCELENTE')) return 'excelente';
        if (str_contains($letterGrade, 'MUY BUENO')) return 'muy-bueno';
        if (str_contains($letterGrade, 'BUENO')) return 'bueno';
        if (str_contains($letterGrade, 'REGULAR')) return 'regular';
        if (str_contains($letterGrade, 'DEBE MEJORAR')) return 'debe-mejorar';
        
        return 'secondary';
    }
    
    // FUNCIÓN PARA OBTENER CLASE DE TIPO DE MATERIA BASADA EN is_average
    function getSubjectTypeClass($subject) {
        if ($subject['is_behavior'] ?? false) {
            return 'behavior';
        }
        
        // Usar is_average para determinar el tipo
        $isAverage = $subject['is_average'] ?? false;
        $subjectType = strtolower($subject['type'] ?? '');
        
        // Si is_average = true -> Cuantitativa
        // Si is_average = false -> Cualitativa
        if ($isAverage) {
            return 'quantitative';
        } else {
            // Verificar también el subject_type como respaldo
            if (str_contains($subjectType, 'cuantitativa') || str_contains($subjectType, 'quantitative')) {
                return 'quantitative';
            } elseif (str_contains($subjectType, 'qualitative')) {
                return 'qualitative';
            } else {
                return 'qualitative'; // Por defecto, si no es average, es cualitativa
            }
        }
    }
    
    // FUNCIÓN PARA OBTENER TEXTO DE TIPO
    function getSubjectTypeText($subject) {
        if ($subject['is_behavior'] ?? false) {
            return 'Comportamiento';
        }
        
        $isAverage = $subject['is_average'] ?? false;
        
        if ($isAverage) {
            return 'Cuantitativa';
        } else {
            return 'Cualitativa';
        }
    }
    
    // FUNCIÓN PARA OBTENER CLASE DE BADGE
    function getSubjectBadgeClass($subject) {
        if ($subject['is_behavior'] ?? false) {
            return 'badge-behavior';
        }
        
        $isAverage = $subject['is_average'] ?? false;
        
        if ($isAverage) {
            return 'badge-quantitative';
        } else {
            return 'badge-qualitative';
        }
    }
    
    // FUNCIÓN PARA CONTAR MATERIAS POR TIPO
    function countSubjectsByType($subjects) {
        $counts = [
            'quantitative' => 0,
            'qualitative' => 0,
            'behavior' => 0
        ];
        
        foreach($subjects ?? [] as $subject) {
            $typeClass = getSubjectTypeClass($subject);
            if (isset($counts[$typeClass])) {
                $counts[$typeClass]++;
            }
        }
        
        return $counts;
    }
@endphp
        
        <!-- Resumen por tipos de materias -->
@php
    // Contar materias por tipo usando is_average
    $subjectTypesCount = countSubjectsByType($summaryData['subjects'] ?? []);
@endphp
<!-- Encabezado del reporte -->
        <div class="report-header">
            <div class="row align-items-center">
                <div class="col-md-2 text-center">
                    <div class="student-photo mx-auto">
                        <i class="fas fa-school"></i>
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
                    
                </div>
            </div>
        </div>
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card summary-card">
            <div class="card-body">
                <h6 class="card-title text-muted d-flex align-items-center">
                    <i class="fas fa-chart-line me-2"></i>Materias Cuantitativas
                    <span class="badge badge-quantitative ms-2 small">is_average = true</span>
                </h6>
                <h2 class="text-primary">{{ $subjectTypesCount['quantitative'] ?? 0 }}</h2>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar bg-primary" role="progressbar" 
                         style="width: {{ ($metadata['total_subjects'] ?? 0) > 0 ? (($subjectTypesCount['quantitative'] ?? 0) / $metadata['total_subjects']) * 100 : 0 }}%">
                    </div>
                </div>
                <small class="text-muted mt-2 d-block">
                    Materias que promedian en la nota final
                </small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card summary-card">
            <div class="card-body">
                <h6 class="card-title text-muted d-flex align-items-center">
                    <i class="fas fa-pencil-alt me-2"></i>Materias Cualitativas
                    <span class="badge badge-qualitative ms-2 small">is_average = false</span>
                </h6>
                <h2 class="text-primary">{{ $subjectTypesCount['qualitative'] ?? 0 }}</h2>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar bg-info" role="progressbar" 
                         style="width: {{ ($metadata['total_subjects'] ?? 0) > 0 ? (($subjectTypesCount['qualitative'] ?? 0) / $metadata['total_subjects']) * 100 : 0 }}%">
                    </div>
                </div>
                <small class="text-muted mt-2 d-block">
                    Materias que no promedian en la nota final
                </small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card summary-card">
            <div class="card-body">
                <h6 class="card-title text-muted d-flex align-items-center">
                    <i class="fas fa-user-check me-2"></i>Comportamiento
                    <span class="badge badge-behavior ms-2 small">is_behavior = true</span>
                </h6>
                <h2 class="text-primary">{{ $subjectTypesCount['behavior'] ?? 0 }}</h2>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar bg-warning" role="progressbar" 
                         style="width: {{ ($metadata['total_subjects'] ?? 0) > 0 ? (($subjectTypesCount['behavior'] ?? 0) / $metadata['total_subjects']) * 100 : 0 }}%">
                    </div>
                </div>
                <small class="text-muted mt-2 d-block">
                    Evaluación de conducta y actitud
                </small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card summary-card">
            <div class="card-body">
                <h6 class="card-title text-muted">
                    <i class="fas fa-print me-2"></i>Exportar Reporte
                </h6>
                <button id="exportPdfCardBtn" class="btn pdf-btn w-100 mb-2">
                    <i class="fas fa-file-pdf me-2"></i>Exportar a PDF
                </button>
                <button onclick="window.print()" class="btn btn-outline-primary w-100">
                    <i class="fas fa-print me-2"></i>Imprimir
                </button>
            </div>
        </div>
    </div>
</div>
        
        <!-- Matriz principal MEJORADA -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">
                                <i class="fas fa-table text-primary me-2"></i>Reporte por Período
                            </h5>
                            <small class="text-muted">
                                <span class="badge badge-quantitative me-2">Cuantitativa</span>
                                <span class="badge badge-qualitative me-2">Cualitativa</span>
                                <span class="badge badge-behavior">Comportamiento</span>
                            </small>
                        </div>
                        <div>
                           
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="scrollable-table">
                           <table class="table table-bordered table-hover mb-0" id="mainReportTable">
    <thead class="sticky-header">
        <tr>
            <!-- COLUMNA NÚMERO COMPACTA -->
            <th class="compact-number-cell bg-light text-center" 
                style="width: 25px; min-width: 25px; max-width: 25px;">N°</th>
            
            <!-- COLUMNA NOMBRE MÁS ANCHA -->
            <th class="compact-name-cell bg-light" 
                style="min-width: 140px; max-width: 140px;">ESTUDIANTE</th>
            
            <!-- COLUMNA PERÍODO MÁS COMPACTA -->
            <th class="subject-name-vertical bg-light text-center period-header" 
                style="min-width: 40px; max-width: 45px;">PERIODOS</th>
            
            @php
                // Organizar materias por tipo UNA SOLA VEZ AL PRINCIPIO
                $organizedSubjects = [];
                foreach($summaryData['subjects'] ?? [] as $subjectId => $subject) {
                    $typeClass = getSubjectTypeClass($subject);
                    $organizedSubjects[$typeClass][$subjectId] = $subject;
                }
                
                // Ordenar por tipo: Cuantitativa -> Cualitativa -> Comportamiento -> Otros
                $typeOrder = ['quantitative', 'qualitative', 'behavior', 'other'];
                $sortedSubjects = [];
                foreach($typeOrder as $type) {
                    if (isset($organizedSubjects[$type])) {
                        $sortedSubjects = array_merge($sortedSubjects, $organizedSubjects[$type]);
                    }
                }
                
                $totalSubjects = count($sortedSubjects);
            @endphp
            
            <!-- ENCABEZADOS DE MATERIAS -->
            @foreach($sortedSubjects as $subjectId => $subject)
                @php
                    $subjectTypeClass = getSubjectTypeClass($subject);
                    $subjectBadgeClass = getSubjectBadgeClass($subject);
                @endphp
                
                <th class="bg-light text-center subject-header-simple subject-type-{{ $subjectTypeClass }}"
                    style="min-width: 40px; max-width: 45px; width: 45px;">
                    <div class="subject-header-simple-content" style="height: 100px;">
                        <div class="subject-name-vertical-multiline">
    <span style="font-size: 9px; line-height: 1.1; word-break: break-word;">
        @php
            $subjectName = $subject['name'];
            // Insertar espacios cada 8-10 caracteres para forzar saltos
            if (strlen($subjectName) > 10) {
                $words = explode(' ', $subjectName);
                if (count($words) === 1) {
                    // Si es una sola palabra larga, dividirla
                    $chunkSize = 8;
                    $chunks = str_split($subjectName, $chunkSize);
                    $subjectName = implode(' ', $chunks);
                }
            }
        @endphp
        {{ $subjectName }}
    </span>
</div>
                    </div>
                </th>
            @endforeach
            
            <!-- PROMEDIO PERÍODO -->
            <th class="bg-light text-center compact-header" 
                style="min-width: 40px; max-width: 45px;">PROM.</th>
            
            <!-- COMPORTAMIENTO (si aplica) -->
            @if($use_behavior_legend ?? false)
            <th class="bg-light text-center compact-header" 
                style="min-width: 35px; max-width: 40px;">COMP.</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @php
            // Calcular colspan una sola vez
            $colspanTotal = 3 + $totalSubjects + ($use_behavior_legend ? 1 : 0);
        @endphp
        
        @foreach($matrixData ?? [] as $studentId => $student)
            @php
                $periodsCount = count($summaryData['periods'] ?? []);
            @endphp
            
            <!-- ENCABEZADO DEL ESTUDIANTE (UNA SOLA FILA PARA LA CABECERA) -->
            <tr class="table-primary pdf-student-header">
                <!-- NÚMERO -->
                <td class="text-center fw-bold align-middle compact-number-cell"
                    rowspan="{{ $periodsCount + 2 }}" 
                    style="width: 25px; min-width: 25px; max-width: 25px; padding: 2px !important; font-size: 10px;">
                    {{ $loop->iteration }}
                </td>
                
                <!-- NOMBRE DEL ESTUDIANTE MÁS ANCHO -->
                <td class="align-middle compact-name-cell" 
                    rowspan="{{ $periodsCount + 2 }}"
                    style="min-width: 140px; max-width: 140px; width: 140px; padding: 3px !important;">
                    <div class="two-line-name fw-bold" style="font-size: 11px; line-height: 1.2;">
                        @php
                            $fullName = trim($student['info']['name']);
                            $nameParts = explode(' ', $fullName);
                            
                            if (count($nameParts) >= 2) {
                                // Primera línea: Primer nombre + primer apellido (si existe)
                                $line1 = $nameParts[0];
                                if (isset($nameParts[1]) && strlen($nameParts[1]) > 0) {
                                    $line1 .= ' ' . $nameParts[1];
                                }
                                
                                // Segunda línea: Resto de apellidos
                                $line2 = '';
                                if (count($nameParts) > 2) {
                                    $remaining = array_slice($nameParts, 2);
                                    $line2 = implode(' ', $remaining);
                                    // Acortar si es muy largo
                                    if (strlen($line2) > 20) {
                                        $line2 = substr($line2, 0, 18) . '...';
                                    }
                                }
                            } else {
                                // Si solo tiene un nombre, dividirlo
                                if (strlen($fullName) > 15) {
                                    $line1 = substr($fullName, 0, 15);
                                    $line2 = substr($fullName, 15, 12);
                                    if (strlen($line2) > 0) {
                                        $line2 .= strlen($fullName) > 27 ? '...' : '';
                                    }
                                } else {
                                    $line1 = $fullName;
                                    $line2 = '';
                                }
                            }
                        @endphp
                        <span title="{{ $student['info']['name'] }}" 
                              style="display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            {{ $line1 }}
                        </span>
                        @if(!empty($line2))
                        <span style="display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            {{ $line2 }}
                        </span>
                        @endif
                    </div>
                    <div class="compact-student-code text-muted" style="font-size: 8px; line-height: 1; margin-top: 2px;">
                        <i class="fas fa-hashtag" style="font-size: 7px;"></i> {{ $student['info']['code'] }}
                    </div>
                </td>
            </tr>
            
            <!-- FILAS PARA CADA PERÍODO -->
            @foreach($summaryData['periods'] ?? [] as $periodId => $period)
            <tr class="student-period-row hover-row">
                <!-- NOMBRE DEL PERÍODO MÁS COMPACTO -->
                <td class="text-center align-middle period-cell"
                    style="min-width: 40px; max-width: 45px; width: 45px; padding: 2px !important;">
                    <div class="period-badge-compact" style="font-size: 9px; padding: 1px 3px;">
                        {{ $period['name'] }}
                    </div>
                </td>
                
                <!-- CALIFICACIONES POR MATERIA -->
                @foreach($sortedSubjects as $subjectId => $subject)
                    @php
                        $subjectData = $student['subjects'][$subjectId] ?? null;
                        $periodData = $subjectData['periods'][$periodId] ?? null;
                        $periodLetterGrade = $periodData['letter_grade'] ?? 'N/E';
                        $colorClass = getLetterColorClass($periodLetterGrade);
                        $subjectTypeClass = getSubjectTypeClass($subject);
                        $shortGrade = $periodLetterGrade !== 'N/E' ? Str::limit($periodLetterGrade, 3) : '-';
                    @endphp
                    
                    <td class="text-center align-middle pdf-grade-cell subject-row-{{ $subjectTypeClass }}"
                        style="min-width: 40px; max-width: 45px; width: 45px; padding: 2px !important;">
                        @if($periodData && $periodLetterGrade !== 'N/E')
                        <div class="grade-container" title="{{ $subject['name'] }}: {{ $periodLetterGrade }}">
                            <div class="letter-grade-compact {{ $colorClass }}"
                                 style="padding: 1px 3px; font-size: 9px; min-width: 35px;">
                                {{ $shortGrade }}
                            </div>
                        </div>
                        @else
                        <span class="text-muted" style="font-size: 9px;">-</span>
                        @endif
                    </td>
                @endforeach
                
                <!-- PROMEDIO DEL PERÍODO -->
                <td class="text-center align-middle bg-light compact-cell"
                    style="min-width: 40px; max-width: 45px; width: 45px; padding: 2px !important;">
                    @if(isset($student['period_averages'][$periodId]))
                        @php
                            $periodLetter = $student['period_averages'][$periodId]['letter_grade'] ?? 'N/E';
                            $periodColor = getLetterColorClass($periodLetter);
                            $shortLetter = $periodLetter !== 'N/E' ? Str::limit($periodLetter, 3) : '-';
                        @endphp
                        <div class="letter-grade-compact {{ $periodColor }}"
                             style="padding: 1px 3px; font-size: 9px; min-width: 35px;">
                            {{ $shortLetter }}
                        </div>
                    @else
                        <span class="text-muted" style="font-size: 9px;">-</span>
                    @endif
                </td>
                
                <!-- COMPORTAMIENTO DEL PERÍODO -->
                @if($use_behavior_legend ?? false)
                <td class="text-center align-middle compact-cell"
                    style="min-width: 35px; max-width: 40px; width: 40px; padding: 2px !important;">
                    @if(isset($periodData) && isset($periodData['behavior_legend']))
                        @php
                            $behaviorText = $periodData['behavior_legend'];
                            $abbreviations = [
                                'EXCELENTE' => 'E',
                                'MUY BUENO' => 'MB',
                                'BUENO' => 'B',
                                'REGULAR' => 'R',
                                'DEBE MEJORAR' => 'DM'
                            ];
                            
                            $abbreviated = $behaviorText;
                            foreach($abbreviations as $full => $abbr) {
                                if (stripos($behaviorText, $full) !== false) {
                                    $abbreviated = $abbr;
                                    break;
                                }
                            }
                        @endphp
                        <span class="badge-compact bg-warning text-dark"
                              style="font-size: 8px; padding: 1px 2px;"
                              title="{{ $behaviorText }}">
                            {{ $abbreviated }}
                        </span>
                    @else
                        <span class="text-muted" style="font-size: 9px;">-</span>
                    @endif
                </td>
                @endif
            </tr>
            @endforeach
            
            <!-- FILA DE RESUMEN FINAL -->
            <tr class="table-success">
                <!-- ETIQUETA PROM. FINAL MÁS COMPACTA -->
                <td class="text-center align-middle fw-bold final-label"
                    style="min-width: 40px; max-width: 45px; width: 45px; padding: 2px !important; font-size: 9px;">
                    <i class="fas fa-chart-line me-1"></i>FINAL
                </td>
                
                <!-- PROMEDIOS FINALES POR MATERIA -->
                @foreach($sortedSubjects as $subjectId => $subject)
                    @php
                        $subjectData = $student['subjects'][$subjectId] ?? null;
                        $finalLetter = $subjectData['letter_grade'] ?? 'N/E';
                        $finalColor = getLetterColorClass($finalLetter);
                        $subjectTypeClass = getSubjectTypeClass($subject);
                        $shortFinalLetter = $finalLetter !== 'N/E' ? Str::limit($finalLetter, 3) : '-';
                    @endphp
                    
                    <td class="text-center align-middle subject-row-{{ $subjectTypeClass }} final-grade-cell"
                        style="min-width: 40px; max-width: 45px; width: 45px; padding: 2px !important;">
                        @if($subjectData)
                            <div class="final-grade" title="{{ $subject['name'] }}: {{ $finalLetter }}">
                                <div class="letter-grade-compact {{ $finalColor }} fw-bold"
                                     style="padding: 1px 3px; font-size: 9px; min-width: 35px;">
                                    {{ $shortFinalLetter }}
                                </div>
                            </div>
                        @else
                            <span class="text-muted" style="font-size: 9px;">-</span>
                        @endif
                    </td>
                @endforeach
                
                <!-- PROMEDIO GENERAL FINAL -->
                <td class="text-center align-middle bg-warning final-overall"
                    style="min-width: 40px; max-width: 45px; width: 45px; padding: 2px !important;">
                    @php
                        $overallLetter = $student['overall_average_letter'] ?? 'N/E';
                        $overallColor = getLetterColorClass($overallLetter);
                        $shortOverallLetter = $overallLetter !== 'N/E' ? Str::limit($overallLetter, 3) : '-';
                    @endphp
                    <div class="letter-grade-compact {{ $overallColor }} fw-bold"
                         style="padding: 2px 3px; font-size: 10px; min-width: 35px;">
                        {{ $shortOverallLetter }}
                    </div>
                </td>
                
                <!-- COMPORTAMIENTO FINAL -->
                @if($use_behavior_legend ?? false)
                <td class="text-center align-middle final-behavior-cell"
                    style="min-width: 35px; max-width: 40px; width: 40px; padding: 2px !important;">
                    @php
                        $behaviorLegend = $student['overall_behavior_legend'] ?? 'N/E';
                        $behaviorColorClass = '';
                        
                        if ($behaviorLegend && $behaviorLegend !== 'N/E') {
                            $behaviorLegendUpper = strtoupper(trim($behaviorLegend));
                            
                            if (str_contains($behaviorLegendUpper, 'EXCELENTE')) {
                                $behaviorColorClass = 'bg-success text-white';
                            } elseif (str_contains($behaviorLegendUpper, 'MUY BUENO')) {
                                $behaviorColorClass = 'bg-info text-white';
                            } elseif (str_contains($behaviorLegendUpper, 'BUENO')) {
                                $behaviorColorClass = 'bg-primary text-white';
                            } elseif (str_contains($behaviorLegendUpper, 'REGULAR')) {
                                $behaviorColorClass = 'bg-warning text-dark';
                            } elseif (str_contains($behaviorLegendUpper, 'DEBE MEJORAR')) {
                                $behaviorColorClass = 'bg-danger text-white';
                            } else {
                                $behaviorColorClass = 'bg-secondary text-white';
                            }
                            
                            // Abreviar
                            $abbreviations = [
                                'EXCELENTE' => 'E',
                                'MUY BUENO' => 'MB',
                                'BUENO' => 'B',
                                'REGULAR' => 'R',
                                'DEBE MEJORAR' => 'DM'
                            ];
                            
                            $abbreviatedBehavior = $behaviorLegend;
                            foreach($abbreviations as $full => $abbr) {
                                if (stripos($behaviorLegend, $full) !== false) {
                                    $abbreviatedBehavior = $abbr;
                                    break;
                                }
                            }
                        } else {
                            $behaviorColorClass = 'bg-secondary text-white';
                            $abbreviatedBehavior = '-';
                        }
                    @endphp
                    <span class="badge-compact {{ $behaviorColorClass }}"
                          style="font-size: 8px; padding: 1px 2px;"
                          title="{{ $behaviorLegend }}">
                        {{ $abbreviatedBehavior }}
                    </span>
                </td>
                @endif
            </tr>
            
            <!-- SEPARADOR ENTRE ESTUDIANTES -->
            <tr class="student-separator">
                <td colspan="{{ $colspanTotal }}" 
                    style="height: 3px; background-color: #f1f3f4; padding: 0 !important;"></td>
            </tr>
        @endforeach
    </tbody>
</table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Estadísticas por materia MEJORADA -->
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
                        <!-- Agrupar estadísticas por tipo -->
                        @php
                            $organizedStats = [];
                            foreach($summaryData['subject_stats'] ?? [] as $subjectId => $stats) {
                                $subject = $summaryData['subjects'][$subjectId] ?? [];
                                $typeClass = getSubjectTypeClass($subject);
                                $typeText = getSubjectTypeText($subject);
                                $badgeClass = getSubjectBadgeClass($subject);
                                
                                if (!isset($organizedStats[$typeText])) {
                                    $organizedStats[$typeText] = [
                                        'class' => $typeClass,
                                        'badge_class' => $badgeClass,
                                        'subjects' => []
                                    ];
                                }
                                
                                $organizedStats[$typeText]['subjects'][$subjectId] = $stats;
                            }
                        @endphp
                        
                        @foreach($organizedStats as $typeName => $typeData)
                            <div class="mb-4">
                                <h6 class="d-flex align-items-center">
                                    <span class="subject-type-badge {{ $typeData['badge_class'] }} me-2">
                                        {{ $typeName }}
                                    </span>
                                    <span class="text-muted small">
                                        ({{ count($typeData['subjects']) }} materias)
                                    </span>
                                </h6>
                                <div class="row">
                                    @foreach($typeData['subjects'] as $subjectId => $stats)
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <div class="card h-100 border-start subject-type-{{ $typeData['class'] }}">
                                            <div class="card-body">
                                                <h6 class="card-title d-flex justify-content-between align-items-start">
                                                    <span>{{ $stats['name'] }}</span>
                                                    <span class="subject-type-badge {{ $typeData['badge_class'] }} small">
                                                        {{ $typeName }}
                                                    </span>
                                                </h6>
                                                <div class="subject-stats">
                                                    <div class="mb-2">
                                                        <small class="text-muted">Distribución de calificaciones:</small>
                                                    </div>
                                                    @if(isset($stats['distribution']) && count($stats['distribution']) > 0)
                                                        @foreach($stats['distribution'] as $letter => $count)
                                                        <div class="d-flex justify-content-between mb-1 align-items-center">
                                                            <span class="letter-grade {{ getLetterColorClass($letter) }}" 
                                                                  style="padding: 2px 6px; font-size: 10px;">
                                                                {{ $letter }}
                                                            </span>
                                                            <div>
                                                                <span class="fw-bold">{{ $count }}</span>
                                                                <small class="text-muted ms-1">
                                                                    ({{ round(($count / $stats['count']) * 100) }}%)
                                                                </small>
                                                            </div>
                                                        </div>
                                                        @endforeach
                                                    @else
                                                        <div class="text-muted small">Sin datos disponibles</div>
                                                    @endif
                                                    
                                                    @if(isset($stats['most_common']))
                                                    <div class="mt-3 pt-2 border-top">
                                                        <small class="text-muted">Calificación más común:</small>
                                                        <div class="d-flex align-items-center mt-1">
                                                            <div class="letter-grade {{ getLetterColorClass($stats['most_common']) }} me-2">
                                                                {{ $stats['most_common'] }}
                                                            </div>
                                                            <small class="text-muted">
                                                                {{ round(($stats['distribution'][$stats['most_common']] / $stats['count']) * 100) }}% de los estudiantes
                                                            </small>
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
                        @endforeach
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
                                Este reporte fue generado el {{ date('d/m/Y H:i:s') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// ==============================================
// FUNCIÓN COMPLETA CON PROMEDIOS (MANTIENIENDO LO QUE YA FUNCIONA)
// ==============================================

function exportTableToPDF() {
    console.log('🔄 Iniciando generación de PDF...');
    
    // Mostrar loader simple
    const loader = document.createElement('div');
    loader.id = 'pdf-loader';
    loader.innerHTML = `
        <div style="
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
        ">
            <div style="
                background: white;
                padding: 30px;
                border-radius: 10px;
                text-align: center;
                min-width: 200px;
            ">
                <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;"></div>
                <p class="mt-3 fw-bold">Generando PDF...</p>
                <p class="text-muted small">Extrayendo datos y promedios</p>
            </div>
        </div>
    `;
    document.body.appendChild(loader);
    
    try {
        console.log('📋 Extrayendo nombres de materias...');
        
        // ============================================
        // 1. EXTRAER NOMBRES REALES DE LAS MATERIAS (MANTENER ESTO)
        // ============================================
        const subjectNames = [];
        const subjectHeaders = document.querySelectorAll('#mainReportTable thead .subject-header-simple');
        
        subjectHeaders.forEach((header, index) => {
            try {
                const verticalDiv = header.querySelector('.subject-name-vertical');
                
                if (verticalDiv) {
                    const spanElement = verticalDiv.querySelector('span');
                    if (spanElement && spanElement.textContent.trim()) {
                        subjectNames.push(spanElement.textContent.trim());
                        return;
                    }
                    
                    if (verticalDiv.textContent.trim()) {
                        subjectNames.push(verticalDiv.textContent.trim());
                        return;
                    }
                }
                
                const headerText = header.textContent.trim();
                if (headerText && headerText !== '') {
                    subjectNames.push(headerText.replace(/[\n\r]/g, ' ').replace(/\s+/g, ' ').trim());
                    return;
                }
                
                subjectNames.push(`Materia ${index + 1}`);
                
            } catch (e) {
                subjectNames.push(`Materia ${index + 1}`);
            }
        });
        
        console.log('📚 Total materias:', subjectNames.length);
        
        // ============================================
        // 2. OBTENER DATOS COMPLETOS DE ESTUDIANTES CON PROMEDIOS
        // ============================================
        console.log('👨‍🎓 Extrayendo datos completos de estudiantes...');
        const studentsData = [];
        
        const studentSections = document.querySelectorAll('#mainReportTable tbody tr.pdf-student-header');
        
        studentSections.forEach((studentSection, studentIndex) => {
            try {
                const studentNumber = (studentIndex + 1).toString();
                const studentName = extractStudentName(studentSection);
                
                const student = {
                    number: studentNumber,
                    name: studentName,
                    periods: [],
                    finalGrades: [],
                    periodAverages: [],
                    finalAverage: null
                };
                
                // ======================================
                // EXTRAER PERÍODOS CON SUS PROMEDIOS
                // ======================================
                let currentRow = studentSection.nextElementSibling;
                let periodCount = 0;
                
                while (currentRow && !currentRow.classList.contains('table-success')) {
                    if (currentRow.classList.contains('student-period-row')) {
                        const periodName = extractPeriodName(currentRow, periodCount);
                        const grades = extractGradesFromRow(currentRow, subjectNames.length);
                        
                        // EXTRAER PROMEDIO DEL PERÍODO
                        let periodAverage = extractPeriodAverage(currentRow);
                        
                        student.periods.push({
                            name: periodName,
                            grades: grades,
                            average: periodAverage
                        });
                        
                        student.periodAverages.push(periodAverage);
                        periodCount++;
                    }
                    currentRow = currentRow.nextElementSibling;
                }
                
                // ======================================
                // EXTRAER FILA DE PROMEDIO FINAL (TABLE-SUCCESS)
                // ======================================
                if (currentRow && currentRow.classList.contains('table-success')) {
                    // 1. Calificaciones finales por materia
                    const finalGradeCells = currentRow.querySelectorAll('.final-grade-cell');
                    finalGradeCells.forEach(cell => {
                        const grade = cell.querySelector('.letter-grade-compact')?.textContent?.trim() || 
                                    cell.textContent?.trim() || '-';
                        student.finalGrades.push(grade);
                    });
                    
                    // 2. Promedio final general
                    const finalAvgElement = currentRow.querySelector('.final-overall .letter-grade-compact');
                    if (finalAvgElement) {
                        student.finalAverage = finalAvgElement.textContent.trim();
                    } else {
                        // Buscar en otras celdas
                        const avgCells = currentRow.querySelectorAll('.final-overall td');
                        avgCells.forEach(cell => {
                            if (cell.textContent.trim() && cell.textContent.trim() !== '-') {
                                student.finalAverage = cell.textContent.trim();
                            }
                        });
                    }
                }
                
                studentsData.push(student);
                console.log(`✅ Estudiante ${studentIndex + 1}: ${studentName} - Prom. Final: ${student.finalAverage || 'N/A'}`);
                
            } catch (e) {
                console.error(`❌ Error con estudiante ${studentIndex + 1}:`, e);
            }
        });
        
        console.log('👥 Total estudiantes procesados:', studentsData.length);
        
        // ============================================
        // 3. CREAR NOMBRES CORTOS PARA CABECERAS
        // ============================================
        const shortSubjectNames = subjectNames.map((name, idx) => {
            return createShortName(name, idx + 1);
        });
        
        // ============================================
        // 4. PREPARAR TABLA COMPLETA CON PROMEDIOS
        // ============================================
        const tableBody = [];
        
        // FILA 1: Encabezados principales
        const mainHeaders = ['#', 'ESTUDIANTE', 'PER.', ...shortSubjectNames, 'PROM'];
        tableBody.push(mainHeaders.map((text, idx) => ({
            text: text,
            bold: true,
            fontSize: idx >= 3 ? 6 : 7,
            fillColor: '#1e3c72',
            color: 'white',
            alignment: 'center'
        })));
        
        // FILA 2: Nombres completos de materias
        const fullNameHeaders = ['', '', '', ...subjectNames.map(name => 
            name.length > 15 ? name.substring(0, 12) + '...' : name
        ), ''];
        
        tableBody.push(fullNameHeaders.map((text, idx) => ({
            text: text || '',
            fontSize: 5,
            fillColor: '#f8f9fa',
            color: '#666',
            alignment: 'center',
            border: [true, false, true, false]
        })));
        
        // ============================================
        // 5. AGREGAR DATOS DE ESTUDIANTES
        // ============================================
        studentsData.forEach((student, studentIdx) => {
            // FILAS DE PERÍODOS
            student.periods.forEach((period, periodIdx) => {
                const row = [
                    periodIdx === 0 ? student.number : '',
                    periodIdx === 0 ? formatNameForPDF(student.name) : '',
                    period.name.substring(0, 3).toUpperCase(),
                    ...period.grades.map(g => g === '-' ? '' : g),
                    period.average // PROMEDIO DEL PERÍODO
                ];
                
                tableBody.push(row.map((cell, cellIdx) => ({
                    text: cell || '',
                    fontSize: cellIdx === row.length - 1 ? 8 : 7,
                    alignment: 'center',
                    bold: cellIdx === row.length - 1,
                    fillColor: cellIdx === row.length - 1 ? '#fff3e0' : 'white',
                    border: [true, true, true, true]
                })));
            });
            
            // ======================================
            // FILA DE CALIFICACIONES FINALES
            // ======================================
            if (student.finalGrades.length > 0) {
                const finalGradesRow = [
                    '',
                    'CALIF. FINAL',
                    'FINAL',
                    ...student.finalGrades.map(g => g === '-' ? '' : g),
                    student.finalAverage || ''
                ];
                
                tableBody.push(finalGradesRow.map((cell, cellIdx) => {
                    const isAverageColumn = cellIdx === finalGradesRow.length - 1;
                    const isGradeColumn = cellIdx >= 3 && cellIdx < finalGradesRow.length - 1;
                    
                    return {
                        text: cell || '',
                        fontSize: isAverageColumn ? 10 : (isGradeColumn ? 8 : 7),
                        alignment: 'center',
                        bold: true,
                        fillColor: isAverageColumn ? '#fff3cd' : '#e8f5e9',
                        color: isAverageColumn ? '#856404' : 'inherit',
                        border: [true, true, true, true]
                    };
                }));
            }
            
            // ======================================
            // SEPARADOR ENTRE ESTUDIANTES
            // ======================================
            if (studentIdx < studentsData.length - 1) {
                tableBody.push([{
                    text: '',
                    colSpan: mainHeaders.length,
                    border: [false, false, false, true],
                    borderColor: '#eee',
                    borderWidth: 0.5,
                    margin: [0, 2, 0, 2]
                }]);
            }
        });
        
        // ============================================
        // 6. CALCULAR ESTADÍSTICAS
        // ============================================
        const stats = calculateStatistics(studentsData);
        
        // ============================================
        // 7. CREAR PDF COMPLETO
        // ============================================
        const docDefinition = {
            pageOrientation: 'landscape',
            pageSize: 'A4',
            pageMargins: [5, 60, 5, 40],
            
            header: function(currentPage, pageCount) {
                return [
                    {
                        text: 'REPORTE MATRICIAL COMPLETO',
                        style: 'header',
                        alignment: 'center',
                        margin: [0, 5]
                    },
                    {
                        text: document.querySelector('.report-header h4')?.textContent || 'Institución Educativa',
                        style: 'subheader',
                        alignment: 'center',
                        margin: [0, 0, 0, 2]
                    },
                    {
                        text: `Página ${currentPage} de ${pageCount}`,
                        style: 'pageNumber',
                        alignment: 'center'
                    }
                ];
            },
            
            content: [
                // Tabla principal
                {
                    table: {
                        headerRows: 2,
                        dontBreakRows: true,
                        widths: calculateColumnWidths(subjectNames.length),
                        body: tableBody
                    },
                    layout: {
                        hLineWidth: function(i, node) {
                            if (i === 0 || i === 1) return 0.5;
                            return 0.2;
                        },
                        vLineWidth: function() { return 0.2; },
                        hLineColor: function(i) {
                            if (i === 0) return '#1e3c72';
                            if (i === 1) return '#666';
                            return '#ddd';
                        },
                        vLineColor: function() { return '#ddd'; }
                    }
                },
                
                // Espacio
                { text: '\n\n', margin: [0, 10] },
                
                // ESTADÍSTICAS
                {
                    text: '📊 ESTADÍSTICAS GENERALES',
                    style: 'statsTitle',
                    margin: [0, 0, 0, 10]
                },
                {
                    columns: [
                        {
                            width: '50%',
                            stack: [
                                { text: `Total Estudiantes: ${studentsData.length}`, fontSize: 8 },
                                { text: `Total Materias: ${subjectNames.length}`, fontSize: 8 },
                                { text: `Promedio General: ${stats.overallAverage || 'N/A'}`, fontSize: 8 }
                            ]
                        },
                        {
                            width: '50%',
                            stack: [
                                { text: `Estudiantes Aprobados: ${stats.approvedCount || 0}`, fontSize: 8 },
                                { text: `Excelente (A): ${stats.gradeCounts.A || 0}`, fontSize: 8 },
                                { text: `Bueno (B-C): ${stats.gradeCounts.BC || 0}`, fontSize: 8 }
                            ]
                        }
                    ],
                    columnGap: 10,
                    margin: [0, 0, 0, 20]
                },
                
                // REFERENCIA DE MATERIAS
                {
                    text: '📚 REFERENCIA DE MATERIAS',
                    style: 'referenceTitle',
                    margin: [0, 0, 0, 10]
                },
                {
                    columns: createSubjectReference(subjectNames),
                    columnGap: 10,
                    margin: [0, 0, 0, 20]
                },
                
                // LEYENDA
                {
                    text: '📖 LEYENDA DE CALIFICACIONES',
                    style: 'legendTitle',
                    margin: [0, 0, 0, 10]
                },
                {
                    columns: [
                        { width: '20%', text: 'A: Excelente', fontSize: 7 },
                        { width: '20%', text: 'B: Muy Bueno', fontSize: 7 },
                        { width: '20%', text: 'C: Bueno', fontSize: 7 },
                        { width: '20%', text: 'D: Regular', fontSize: 7 },
                        { width: '20%', text: 'E: Debe Mejorar', fontSize: 7 }
                    ]
                },
                
                // Pie de página
                {
                    text: `\nReporte generado el ${new Date().toLocaleDateString('es-ES')}`,
                    style: 'footer',
                    alignment: 'center'
                }
            ],
            
            styles: {
                header: {
                    fontSize: 14,
                    bold: true,
                    color: '#1e3c72'
                },
                subheader: {
                    fontSize: 11,
                    bold: true
                },
                pageNumber: {
                    fontSize: 8,
                    color: '#666'
                },
                statsTitle: {
                    fontSize: 10,
                    bold: true,
                    color: '#1e3c72'
                },
                referenceTitle: {
                    fontSize: 10,
                    bold: true,
                    color: '#1e3c72'
                },
                legendTitle: {
                    fontSize: 10,
                    bold: true,
                    color: '#1e3c72'
                },
                footer: {
                    fontSize: 8,
                    color: '#999',
                    italics: true
                }
            }
        };
        
        // ============================================
        // 8. GENERAR Y DESCARGAR
        // ============================================
        console.log('📄 Generando PDF con promedios...');
        const filename = `Reporte_Con_Promedios_${new Date().toISOString().slice(0,10)}.pdf`;
        
        setTimeout(() => {
            pdfMake.createPdf(docDefinition).download(filename, () => {
                setTimeout(() => {
                    removeLoader();
                    showNotification('✅ PDF con promedios generado', 'success');
                }, 500);
            });
        }, 500);
        
    } catch (error) {
        console.error('❌ Error crítico:', error);
        removeLoader();
        showNotification('❌ Error al generar PDF', 'error');
    }
}

// ============================================
// FUNCIONES AUXILIARES NUEVAS PARA PROMEDIOS
// ============================================

function extractPeriodAverage(row) {
    try {
        // Buscar en celdas compact-cell (promedio del período)
        const avgCells = row.querySelectorAll('td.compact-cell');
        if (avgCells.length > 0) {
            const firstAvgCell = avgCells[0];
            const avgElement = firstAvgCell.querySelector('.letter-grade-compact');
            return avgElement ? avgElement.textContent.trim() : 
                   firstAvgCell.textContent.trim() || '-';
        }
        
        // Buscar en cualquier celda que tenga clase relacionada con promedio
        const possibleAvgCells = row.querySelectorAll('td');
        for (let cell of possibleAvgCells) {
            const text = cell.textContent.trim();
            if (text && text !== '-' && text.length <= 3) {
                return text;
            }
        }
        
        return '-';
    } catch (e) {
        return '-';
    }
}

function calculateStatistics(studentsData) {
    const stats = {
        overallAverage: null,
        approvedCount: 0,
        gradeCounts: { A: 0, B: 0, C: 0, D: 0, E: 0, BC: 0 }
    };
    
    try {
        let totalAvg = 0;
        let count = 0;
        
        studentsData.forEach(student => {
            if (student.finalAverage && student.finalAverage !== '-') {
                const avg = student.finalAverage.toUpperCase();
                
                // Contar por letra
                const firstChar = avg.charAt(0);
                if (stats.gradeCounts[firstChar] !== undefined) {
                    stats.gradeCounts[firstChar]++;
                }
                
                // Contar aprobados (A, B, C)
                if (['A', 'B', 'C'].includes(firstChar)) {
                    stats.approvedCount++;
                }
                
                // Convertir letra a número para promedio general
                const numericValue = letterToNumber(firstChar);
                if (numericValue !== null) {
                    totalAvg += numericValue;
                    count++;
                }
            }
        });
        
        if (count > 0) {
            const avgNumeric = totalAvg / count;
            stats.overallAverage = numberToLetter(avgNumeric);
        }
        
        // Sumar B y C
        stats.gradeCounts.BC = (stats.gradeCounts.B || 0) + (stats.gradeCounts.C || 0);
        
    } catch (e) {
        console.warn('Error calculando estadísticas:', e);
    }
    
    return stats;
}

function letterToNumber(letter) {
    const mapping = {
        'A': 5, 'B': 4, 'C': 3, 'D': 2, 'E': 1
    };
    return mapping[letter.toUpperCase()] || null;
}

function numberToLetter(number) {
    if (number >= 4.5) return 'A';
    if (number >= 3.5) return 'B';
    if (number >= 2.5) return 'C';
    if (number >= 1.5) return 'D';
    return 'E';
}

// ============================================
// FUNCIONES AUXILIARES EXISTENTES (MANTENER)
// ============================================

function extractStudentName(studentRow) {
    try {
        const nameCell = studentRow.querySelector('.compact-name-cell');
        if (!nameCell) return 'Estudiante';
        
        const twoLineDiv = nameCell.querySelector('.two-line-name');
        if (twoLineDiv) {
            const lines = [];
            twoLineDiv.childNodes.forEach(node => {
                if (node.nodeType === 3 && node.textContent.trim()) {
                    lines.push(node.textContent.trim());
                }
                if (node.nodeType === 1 && node.textContent.trim()) {
                    lines.push(node.textContent.trim());
                }
            });
            return lines.join(' ').substring(0, 40);
        }
        
        return nameCell.textContent.trim().substring(0, 40) || 'Estudiante';
        
    } catch (e) {
        return 'Estudiante';
    }
}

function extractPeriodName(row, index) {
    try {
        const periodCell = row.querySelector('.period-cell');
        if (!periodCell) return `P${index + 1}`;
        
        const badge = periodCell.querySelector('.period-badge-compact');
        return badge ? badge.textContent.trim() : periodCell.textContent.trim() || `P${index + 1}`;
    } catch (e) {
        return `P${index + 1}`;
    }
}

function extractGradesFromRow(row, expectedCount) {
    const grades = [];
    try {
        const gradeCells = row.querySelectorAll('td.pdf-grade-cell');
        
        gradeCells.forEach(cell => {
            const gradeElement = cell.querySelector('.letter-grade-compact');
            if (gradeElement && gradeElement.textContent.trim()) {
                grades.push(gradeElement.textContent.trim());
            } else {
                grades.push(cell.textContent.trim() || '-');
            }
        });
        
        while (grades.length < expectedCount) {
            grades.push('-');
        }
        
    } catch (e) {
        for (let i = 0; i < expectedCount; i++) {
            grades.push('-');
        }
    }
    
    return grades;
}

function createShortName(fullName, index) {
    if (!fullName || fullName.startsWith('Materia ')) {
        return `M${index}`;
    }
    
    const words = fullName.split(' ');
    if (words.length > 1) {
        const short = words.map(w => w.charAt(0).toUpperCase()).join('');
        if (short.length >= 2 && short.length <= 4) {
            return short;
        }
    }
    
    return fullName.substring(0, 3).toUpperCase();
}

function formatNameForPDF(name) {
    if (!name) return '';
    return name.length > 25 ? name.substring(0, 22) + '...' : name;
}

function calculateColumnWidths(numSubjects) {
    const baseWidths = [15, 100, 25];
    const subjectWidth = Math.max(20, Math.min(35, 600 / (numSubjects + 2)));
    const subjectWidths = Array(numSubjects).fill(subjectWidth);
    const averageWidth = 25;
    
    return [...baseWidths, ...subjectWidths, averageWidth];
}

function createSubjectReference(subjectNames) {
    const columns = [];
    const maxPerColumn = Math.ceil(subjectNames.length / 3);
    
    for (let col = 0; col < 3; col++) {
        const startIdx = col * maxPerColumn;
        const endIdx = Math.min(startIdx + maxPerColumn, subjectNames.length);
        const columnSubjects = subjectNames.slice(startIdx, endIdx);
        
        const items = columnSubjects.map((name, idx) => {
            const globalIdx = startIdx + idx + 1;
            return {
                text: [
                    { text: `${globalIdx}. `, bold: true, fontSize: 8 },
                    { text: name, fontSize: 7 }
                ],
                margin: [0, 0, 0, 2]
            };
        });
        
        if (items.length > 0) {
            columns.push({
                width: 'auto',
                stack: items
            });
        }
    }
    
    return columns;
}

function removeLoader() {
    const loader = document.getElementById('pdf-loader');
    if (loader) {
        loader.remove();
    }
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.innerHTML = `
        <div style="
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: ${type === 'success' ? '#28a745' : '#dc3545'};
            color: white;
            padding: 12px 24px;
            border-radius: 5px;
            z-index: 9999;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            font-weight: bold;
        ">
            ${message}
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 3000);
}

// ============================================
// INICIALIZACIÓN (MANTENER)
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    console.log('📄 Sistema PDF con promedios inicializando...');
    
    if (typeof pdfMake === 'undefined') {
        console.error('❌ pdfMake no está disponible');
        return;
    }
    
    setTimeout(() => {
        const buttons = [
            '#exportPdfBtn',
            '#exportPdfHeaderBtn',
            '#exportPdfCardBtn',
            '#exportPdfTableBtn',
            '.floating-pdf-btn'
        ];
        
        buttons.forEach(selector => {
            const btn = document.querySelector(selector);
            if (btn) {
                const newBtn = btn.cloneNode(true);
                btn.parentNode.replaceChild(newBtn, btn);
                
                newBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    exportTableToPDF();
                });
                
                console.log(`✅ Botón configurado: ${selector}`);
            }
        });
        
        console.log('✅ Sistema PDF con promedios listo');
    }, 1500);
});

// ============================================
// BOTÓN DEBUG PARA PROMEDIOS
// ============================================

</script>


<!-- Script para tooltips y mejoras visuales -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Inicializar tooltips de Bootstrap
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        }
        
        // Mejorar desplazamiento horizontal
        const tableContainer = document.querySelector('.scrollable-table');
        if (tableContainer) {
            tableContainer.addEventListener('scroll', function() {
                const leftCells = document.querySelectorAll('.student-name-cell');
                leftCells.forEach(cell => {
                    cell.style.transform = `translateX(${this.scrollLeft}px)`;
                });
            });
        }
        
        // Mostrar info en consola
        console.log('Reporte cargado:', {
            estudiantes: {{ $metadata['total_students'] ?? 0 }},
            materias: {{ $metadata['total_subjects'] ?? 0 }},
            modoPrueba: {{ $is_test_mode ? 'true' : 'false' }}
        });
    });

    // Añade este script al final del archivo
document.addEventListener('DOMContentLoaded', function() {
    function adjustTableColumns() {
        const table = document.getElementById('mainReportTable');
        const tableContainer = document.querySelector('.scrollable-table');
        const subjectHeaders = document.querySelectorAll('.subject-header-simple');
        
        if (!table || !tableContainer || subjectHeaders.length === 0) return;
        
        // Calcular ancho disponible
        const containerWidth = tableContainer.clientWidth;
        const fixedColumnsWidth = 250; // Ancho de columnas fijas (nombre, número, período)
        const availableWidth = containerWidth - fixedColumnsWidth;
        
        // Calcular ancho por columna de materia
        const columnsCount = subjectHeaders.length;
        const subjectColumnWidth = Math.max(40, Math.min(60, availableWidth / columnsCount));
        
        // Aplicar ancho a las columnas de materias
        subjectHeaders.forEach(header => {
            header.style.minWidth = `${subjectColumnWidth}px`;
            header.style.maxWidth = `${subjectColumnWidth}px`;
            header.style.width = `${subjectColumnWidth}px`;
        });
        
        // Ajustar celdas de calificaciones
        const gradeCells = document.querySelectorAll('.pdf-grade-cell');
        gradeCells.forEach(cell => {
            cell.style.minWidth = `${subjectColumnWidth}px`;
            cell.style.maxWidth = `${subjectColumnWidth}px`;
            cell.style.width = `${subjectColumnWidth}px`;
        });
        
        console.log('Tabla ajustada:', {
            containerWidth,
            columnsCount,
            subjectColumnWidth,
            availableWidth
        });
    }
    
    // Ajustar al cargar
    adjustTableColumns();
    
    // Ajustar al redimensionar
    window.addEventListener('resize', adjustTableColumns);
    
    // Ajustar después de un breve delay para asegurar que todo esté cargado
    setTimeout(adjustTableColumns, 500);
});
</script>
</body>
</html>