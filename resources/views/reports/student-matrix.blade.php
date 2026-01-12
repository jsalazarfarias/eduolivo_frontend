@extends('layouts.app')

@section('title', 'Reporte Matricial - Resultado')

@section('content')
<div class="container-fluid px-0">
    <!-- Encabezado -->
    <div class="bg-white border-bottom shadow-sm py-3 mb-4">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0">
                        <i class="fas fa-table text-primary me-2"></i>
                        <span class="text-primary">MATRIZ ACADÉMICA</span>
                    </h4>
                    <small class="text-muted">
                        {{ $metadata['institution_name'] }} - {{ $metadata['academic_year'] }}
                    </small>
                </div>
                <div class="d-flex gap-2">
                    <button onclick="window.print()" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-print me-1"></i>Imprimir
                    </button>
                    <a href="{{ route('reports.matrix.index') }}" class="btn btn-outline-success btn-sm">
                        <i class="fas fa-redo me-1"></i>Nueva Matriz
                    </a>
                </div>
            </div>
            
            <!-- Resumen rápido -->
            <div class="row mt-3 g-2">
                <div class="col-md-3 col-6">
                    <div class="card bg-light border">
                        <div class="card-body py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-muted">Estudiantes</small>
                                    <h6 class="mb-0">{{ $metadata['total_students'] }}</h6>
                                </div>
                                <i class="fas fa-users text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card bg-light border">
                        <div class="card-body py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-muted">Materias</small>
                                    <h6 class="mb-0">{{ $metadata['total_subjects'] }}</h6>
                                </div>
                                <i class="fas fa-book text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card bg-light border">
                        <div class="card-body py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-muted">Generado</small>
                                    <h6 class="mb-0">{{ $metadata['generated_at'] }}</h6>
                                </div>
                                <i class="fas fa-calendar text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card bg-light border">
                        <div class="card-body py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-muted">Promedio Gen.</small>
                                    <h6 class="mb-0">
                                        @php
                                            $overallAverage = array_sum(array_column($matrixData, 'overall_average')) / count($matrixData);
                                        @endphp
                                        {{ number_format($overallAverage, 2) }}
                                    </h6>
                                </div>
                                <i class="fas fa-chart-line text-danger"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Leyenda de colores -->
            <div class="row mt-3">
                <div class="col-12">
                    <div class="d-flex flex-wrap gap-3 align-items-center">
                        <small class="fw-bold">Leyenda:</small>
                        <div class="d-flex align-items-center">
                            <span class="badge bg-success me-1">9-10</span>
                            <small>Excelente</small>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="badge bg-info me-1">7-8.9</span>
                            <small>Bueno</small>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="badge bg-warning me-1">5-6.9</span>
                            <small>Regular</small>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="badge bg-danger me-1">0-4.9</span>
                            <small>Necesita mejorar</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contenedor principal SIN scroll horizontal -->
    <div class="container-fluid">
        <!-- Tabla matricial RESPONSIVE -->
        <div class="card border shadow-sm mb-4">
            <div class="card-body p-0">
                <!-- Controles de visualización -->
                <div class="bg-light p-3 border-bottom">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" 
                                       id="searchStudent" 
                                       class="form-control" 
                                       placeholder="Buscar estudiante...">
                            </div>
                        </div>
                        <div class="col-md-6 text-end">
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-primary" onclick="toggleCompactView()">
                                    <i class="fas fa-compress me-1"></i>Compacto
                                </button>
                                <button class="btn btn-outline-success" onclick="highlightTopStudents()">
                                    <i class="fas fa-crown me-1"></i>Top 5
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tabla responsive - SIN min-width -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <!-- Columna: Información del estudiante -->
                                <th class="bg-primary text-white" style="width: 200px;">
                                    <div class="p-2">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-user-graduate me-2"></i>
                                            ESTUDIANTE
                                        </div>
                                    </div>
                                </th>
                                
                                <!-- Columnas de materias - RESPONSIVE -->
                                @foreach($summaryData['subjects'] as $subjectId => $subject)
                                <th class="text-center">
                                    <div class="p-1">
                                        <small class="text-muted d-block" style="font-size: 0.7rem;">{{ $subject['code'] }}</small>
                                        <div class="fw-bold" style="font-size: 0.8rem; line-height: 1.1;">
                                            {{ \Illuminate\Support\Str::limit($subject['name'], 15) }}
                                        </div>
                                        @if(isset($summaryData['averages'][$subjectId]['average']))
                                        <small class="badge bg-info mt-1" style="font-size: 0.65rem;">
                                            {{ number_format($summaryData['averages'][$subjectId]['average'], 1) }}
                                        </small>
                                        @endif
                                    </div>
                                </th>
                                @endforeach
                                
                                <!-- Columnas de resumen -->
                                <th class="bg-warning text-dark text-center" style="width: 80px;">
                                    <div class="p-1">
                                        <i class="fas fa-calculator"></i>
                                        <div class="fw-bold mt-1" style="font-size: 0.8rem;">PROM.</div>
                                    </div>
                                </th>
                                <th class="bg-info text-dark text-center" style="width: 100px;">
                                    <div class="p-1">
                                        <i class="fas fa-chart-bar"></i>
                                        <div class="fw-bold mt-1" style="font-size: 0.8rem;">NIVEL</div>
                                    </div>
                                </th>
                                <th class="bg-success text-white text-center" style="width: 70px;">
                                    <div class="p-1">
                                        <i class="fas fa-trophy"></i>
                                        <div class="fw-bold mt-1" style="font-size: 0.8rem;">POS.</div>
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $position = 1; @endphp
                            @foreach($matrixData as $studentId => $student)
                            <tr class="student-row">
                                <!-- Celda: Información del estudiante -->
                                <td class="bg-light">
                                    <div class="p-2">
                                        <div class="d-flex align-items-center">
                                            <div class="me-2">
                                                @if($student['info']['photo'])
                                                <img src="{{ asset($student['info']['photo']) }}" 
                                                     class="rounded-circle" 
                                                     style="width: 35px; height: 35px; object-fit: cover;"
                                                     alt="{{ $student['info']['name'] }}"
                                                     onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzUiIGhlaWdodD0iMzUiIHZpZXdCb3g9IjAgMCAzNSAzNSIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxNy41IiBjeT0iMTcuNSIgcj0iMTcuNSIgZmlsbD0iIzZGN0Y4QyIvPjxwYXRoIGQ9Ik0xNy41IDIwQzIyLjU0NyAyMCAyNi41IDE2LjU0NyAyNi41IDExLjVDMjYuNSA2LjQ1MyAyMi41NDcgMyAxNy41IDNDMTIuNDUzIDMgOC41IDYuNDUzIDguNSAxMS41QzguNSAxNi41NDcgMTIuNDUzIDIwIDE3LjUgMjBaTTE3LjUgMjMuNUMyMi4xNDYgMjMuNSAyNiAyMC4xOTYgMjYgMTZIOS45OTk5OUM5Ljk5OTk5IDIwLjE5NiAxMy44NTQgMjMuNSAxNy41IDIzLjVaIiBmaWxsPSIjNjE2MTYxIi8+PC9zdmc+'">
                                                @else
                                                <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center"
                                                     style="width: 35px; height: 35px;">
                                                    <i class="fas fa-user text-white" style="font-size: 0.8rem;"></i>
                                                </div>
                                                @endif
                                            </div>
                                            <div>
                                                <strong class="d-block" style="font-size: 0.85rem;">{{ $student['info']['name'] }}</strong>
                                                <small class="text-muted" style="font-size: 0.75rem;">
                                                    <i class="fas fa-id-card me-1"></i>{{ $student['info']['legal_id'] }}
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                
                                <!-- Celdas de calificaciones por materia -->
                                @foreach($summaryData['subjects'] as $subjectId => $subject)
                                <td class="text-center align-middle">
                                    @if(isset($student['subjects'][$subjectId]))
                                        @php $gradeData = $student['subjects'][$subjectId]; @endphp
                                        <div class="py-1">
                                            <span class="badge {{ $gradeData['color_class'] }}" style="font-size: 0.8rem; padding: 4px 6px;">
                                                {{ number_format($gradeData['average'], 1) }}
                                            </span>
                                        </div>
                                    @else
                                        <div class="py-1">
                                            <span class="badge bg-secondary" style="font-size: 0.8rem;">-</span>
                                        </div>
                                    @endif
                                </td>
                                @endforeach
                                
                                <!-- Celda de promedio general -->
                                <td class="text-center align-middle {{ $student['color_class'] ?? '' }}">
                                    <div class="p-1">
                                        <span class="fw-bold" style="font-size: 0.9rem;">
                                            {{ number_format($student['overall_average'], 1) }}
                                        </span>
                                    </div>
                                </td>
                                
                                <!-- Celda de rendimiento -->
                                <td class="text-center align-middle">
                                    <div class="p-1">
                                        @php
                                            $performanceColor = '';
                                            if ($student['performance'] == 'Excelente') {
                                                $performanceColor = 'bg-success';
                                            } elseif ($student['performance'] == 'Bueno') {
                                                $performanceColor = 'bg-info';
                                            } elseif ($student['performance'] == 'Regular') {
                                                $performanceColor = 'bg-warning';
                                            } elseif ($student['performance'] == 'Necesita mejorar') {
                                                $performanceColor = 'bg-danger';
                                            } else {
                                                $performanceColor = 'bg-secondary';
                                            }
                                        @endphp
                                        <span class="badge {{ $performanceColor }} text-white" style="font-size: 0.75rem; padding: 4px 6px;">
                                            {{ $student['performance'] }}
                                        </span>
                                    </div>
                                </td>
                                
                                <!-- Celda de posición -->
                                <td class="text-center align-middle bg-light">
                                    <div class="p-1">
                                        @if($position <= 3)
                                            @if($position == 1)
                                                <i class="fas fa-trophy text-warning" style="font-size: 1rem;"></i>
                                            @elseif($position == 2)
                                                <i class="fas fa-medal text-secondary" style="font-size: 1rem;"></i>
                                            @else
                                                <i class="fas fa-medal" style="color: #cd7f32; font-size: 1rem;"></i>
                                            @endif
                                        @else
                                            <span class="badge bg-primary" style="width: 30px; height: 30px; line-height: 22px; font-size: 0.9rem;">
                                                {{ $position }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @php $position++; @endphp
                            @endforeach
                            
                            <!-- Fila de promedios por materia -->
                            <tr class="table-info">
                                <td class="bg-primary text-white">
                                    <div class="p-2">
                                        <strong style="font-size: 0.85rem;"><i class="fas fa-chart-line me-2"></i>PROMEDIO POR MATERIA</strong>
                                    </div>
                                </td>
                                @foreach($summaryData['subjects'] as $subjectId => $subject)
                                <td class="text-center align-middle">
                                    @if(isset($summaryData['averages'][$subjectId]['average']))
                                    @php $avg = $summaryData['averages'][$subjectId]; @endphp
                                    <div class="p-1">
                                        <span class="badge bg-dark text-white" style="font-size: 0.8rem; padding: 4px 6px;">
                                            {{ number_format($avg['average'], 1) }}
                                        </span>
                                        <div class="mt-1">
                                            <small class="text-muted d-block" style="font-size: 0.65rem;">
                                                <i class="fas fa-arrow-up text-success"></i> {{ number_format($avg['max'], 1) }}
                                            </small>
                                            <small class="text-muted d-block" style="font-size: 0.65rem;">
                                                <i class="fas fa-arrow-down text-danger"></i> {{ number_format($avg['min'], 1) }}
                                            </small>
                                        </div>
                                    </div>
                                    @else
                                    <div class="p-1">
                                        <span class="badge bg-secondary">-</span>
                                    </div>
                                    @endif
                                </td>
                                @endforeach
                                <td colspan="3" class="text-center bg-warning">
                                    <div class="p-2">
                                        <strong style="font-size: 0.85rem;">ESTADÍSTICAS GENERALES</strong>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Estadísticas en formato compacto -->
        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="card h-100">
                    <div class="card-header bg-info text-white py-2">
                        <h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Distribución de Rendimiento</h6>
                    </div>
                    <div class="card-body p-3">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <canvas id="performanceChart" width="180" height="180"></canvas>
                            </div>
                            <div class="col-md-6">
                                <div class="list-group list-group-flush">
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-1">
                                        <span class="small"><i class="fas fa-star text-success me-1"></i>Excelente</span>
                                        <span class="badge bg-success">{{ $summaryData['performance']['excellent'] ?? 0 }}</span>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-1">
                                        <span class="small"><i class="fas fa-thumbs-up text-info me-1"></i>Bueno</span>
                                        <span class="badge bg-info">{{ $summaryData['performance']['good'] ?? 0 }}</span>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-1">
                                        <span class="small"><i class="fas fa-balance-scale text-warning me-1"></i>Regular</span>
                                        <span class="badge bg-warning">{{ $summaryData['performance']['regular'] ?? 0 }}</span>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-1">
                                        <span class="small"><i class="fas fa-exclamation-triangle text-danger me-1"></i>Necesita mejorar</span>
                                        <span class="badge bg-danger">{{ $summaryData['performance']['needs_improvement'] ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 mb-3">
                <div class="card h-100">
                    <div class="card-header bg-success text-white py-2">
                        <h6 class="mb-0"><i class="fas fa-trophy me-2"></i>Top 5 Estudiantes</h6>
                    </div>
                    <div class="card-body p-3">
                        <div class="list-group list-group-flush">
                            @php
                                $topStudents = array_slice($matrixData, 0, 5, true);
                                $topPosition = 1;
                            @endphp
                            @foreach($topStudents as $studentId => $student)
                            <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                                <div class="d-flex align-items-center">
                                    @if($topPosition <= 3)
                                        @if($topPosition == 1)
                                            <i class="fas fa-trophy text-warning me-2"></i>
                                        @elseif($topPosition == 2)
                                            <i class="fas fa-medal text-secondary me-2"></i>
                                        @else
                                            <i class="fas fa-medal me-2" style="color: #cd7f32;"></i>
                                        @endif
                                    @else
                                        <span class="badge bg-dark me-2" style="width: 22px;">{{ $topPosition }}</span>
                                    @endif
                                    <div>
                                        <strong class="d-block" style="font-size: 0.85rem;">{{ $student['info']['name'] }}</strong>
                                        <small class="text-muted" style="font-size: 0.75rem;">{{ $student['info']['legal_id'] }}</small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-success">{{ number_format($student['overall_average'], 1) }}</span>
                                    <small class="d-block text-muted" style="font-size: 0.75rem;">{{ $student['performance'] }}</small>
                                </div>
                            </div>
                            @php $topPosition++; @endphp
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Materias destacadas en formato compacto -->
        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="card h-100">
                    <div class="card-header bg-warning text-dark py-2">
                        <h6 class="mb-0"><i class="fas fa-arrow-up me-2"></i>Top 5 Mejores Materias</h6>
                    </div>
                    <div class="card-body p-3">
                        @php
                            $subjectAverages = [];
                            foreach ($summaryData['averages'] as $subjectId => $data) {
                                if (isset($data['average'])) {
                                    $subjectAverages[$subjectId] = [
                                        'average' => $data['average'],
                                        'name' => $summaryData['subjects'][$subjectId]['name'] ?? 'Desconocido',
                                        'code' => $summaryData['subjects'][$subjectId]['code'] ?? ''
                                    ];
                                }
                            }
                            arsort($subjectAverages);
                            $topSubjects = array_slice($subjectAverages, 0, 5, true);
                        @endphp
                        
                        <div class="list-group list-group-flush">
                            @foreach($topSubjects as $subjectId => $subject)
                            <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                                <div>
                                    <strong class="d-block" style="font-size: 0.85rem;">{{ $subject['name'] }}</strong>
                                    <small class="text-muted" style="font-size: 0.75rem;">{{ $subject['code'] }}</small>
                                </div>
                                <span class="badge bg-success">{{ number_format($subject['average'], 1) }}</span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 mb-3">
                <div class="card h-100">
                    <div class="card-header bg-danger text-white py-2">
                        <h6 class="mb-0"><i class="fas fa-arrow-down me-2"></i>Top 5 Materias a Mejorar</h6>
                    </div>
                    <div class="card-body p-3">
                        @php
                            asort($subjectAverages);
                            $bottomSubjects = array_slice($subjectAverages, 0, 5, true);
                        @endphp
                        
                        <div class="list-group list-group-flush">
                            @foreach($bottomSubjects as $subjectId => $subject)
                            <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                                <div>
                                    <strong class="d-block" style="font-size: 0.85rem;">{{ $subject['name'] }}</strong>
                                    <small class="text-muted" style="font-size: 0.75rem;">{{ $subject['code'] }}</small>
                                </div>
                                <span class="badge bg-danger">{{ number_format($subject['average'], 1) }}</span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Estilos para tabla responsive SIN scroll horizontal */
.table-responsive {
    overflow-x: auto;
    max-width: 100%;
}

/* Ajustar tabla para pantallas grandes */
@media (min-width: 1200px) {
    .table th, .table td {
        padding: 8px !important;
    }
    
    .table th {
        font-size: 0.85rem;
    }
    
    .table td {
        font-size: 0.9rem;
    }
}

/* Ajustar para pantallas medianas */
@media (max-width: 1199px) and (min-width: 768px) {
    .table th, .table td {
        padding: 6px 4px !important;
        font-size: 0.8rem;
    }
    
    .badge {
        padding: 3px 5px !important;
        font-size: 0.75rem !important;
    }
    
    .table th .fw-bold {
        font-size: 0.75rem;
    }
}

/* Ajustar para pantallas pequeñas */
@media (max-width: 767px) {
    .table th, .table td {
        padding: 4px 3px !important;
        font-size: 0.75rem;
    }
    
    .badge {
        padding: 2px 4px !important;
        font-size: 0.7rem !important;
    }
    
    .table th .fw-bold {
        font-size: 0.7rem;
        line-height: 1;
    }
    
    .table th .text-muted {
        font-size: 0.65rem;
    }
    
    /* Reducir imagen de estudiante */
    .table td .rounded-circle {
        width: 30px !important;
        height: 30px !important;
    }
    
    /* Reducir iconos de posición */
    .table td .fa-trophy,
    .table td .fa-medal {
        font-size: 0.9rem !important;
    }
}

/* Efecto hover */
.student-row:hover {
    background-color: #f8f9fa !important;
}

/* Para impresión */
@media print {
    .table-responsive {
        overflow-x: visible !important;
    }
    
    .table {
        width: 100% !important;
    }
    
    .btn, .input-group, .card-header {
        display: none !important;
    }
    
    .card, .card-body {
        border: none !important;
        padding: 0 !important;
    }
}

/* Modo compacto (cuando se activa) */
.compact-mode .table th,
.compact-mode .table td {
    padding: 3px 2px !important;
    font-size: 0.7rem;
}

.compact-mode .badge {
    padding: 1px 3px !important;
    font-size: 0.65rem !important;
}

.compact-mode .table td .rounded-circle {
    width: 25px !important;
    height: 25px !important;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Búsqueda de estudiantes
    document.getElementById('searchStudent').addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase().trim();
        
        document.querySelectorAll('tbody tr.student-row').forEach(row => {
            const studentName = row.querySelector('td:first-child strong').textContent.toLowerCase();
            const studentId = row.querySelector('td:first-child small').textContent.toLowerCase();
            
            if (studentName.includes(searchTerm) || studentId.includes(searchTerm)) {
                row.style.display = '';
                row.classList.add('table-info');
            } else {
                row.style.display = 'none';
                row.classList.remove('table-info');
            }
        });
        
        // Si está vacío, quitar todas las clases
        if (!searchTerm) {
            document.querySelectorAll('tbody tr.student-row').forEach(row => {
                row.classList.remove('table-info');
            });
        }
    });
    
    // Gráfico de distribución
    const ctx = document.getElementById('performanceChart').getContext('2d');
    const performanceData = @json($summaryData['performance'] ?? []);
    
    const data = [
        performanceData.excellent || 0,
        performanceData.good || 0,
        performanceData.regular || 0,
        performanceData.needs_improvement || 0
    ];
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Excelente', 'Bueno', 'Regular', 'Necesita mejorar'],
            datasets: [{
                data: data,
                backgroundColor: [
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(23, 162, 184, 0.8)',
                    'rgba(255, 193, 7, 0.8)',
                    'rgba(220, 53, 69, 0.8)'
                ],
                borderWidth: 1,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = total > 0 ? Math.round((context.raw / total) * 100) : 0;
                            return `${context.label}: ${context.raw} (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
});

function toggleCompactView() {
    const table = document.querySelector('table');
    const button = document.querySelector('[onclick="toggleCompactView()"]');
    
    if (table.classList.contains('compact-mode')) {
        table.classList.remove('compact-mode');
        button.innerHTML = '<i class="fas fa-compress me-1"></i>Compacto';
    } else {
        table.classList.add('compact-mode');
        button.innerHTML = '<i class="fas fa-expand me-1"></i>Normal';
    }
}

function highlightTopStudents() {
    // Remover resaltado anterior
    document.querySelectorAll('tbody tr.student-row').forEach(row => {
        row.classList.remove('table-success');
    });
    
    // Resaltar top 5
    document.querySelectorAll('tbody tr.student-row').forEach((row, index) => {
        if (index < 5) {
            row.classList.add('table-success');
        }
    });
    
    // Mostrar notificación
    showNotification('Top 5 estudiantes resaltados en verde', 'success');
}

function showNotification(message, type = 'info') {
    // Crear notificación simple
    alert(message);
}
</script>
@endsection