@extends('layouts.app')

@section('title', 'Reporte Académico')

@section('content')
<div class="container-fluid px-4">
    <div class="row">
        <div class="col-12">
            <!-- Encabezado del reporte -->
            <div class="card mb-4">
                <div class="card-body bg-gradient bg-primary text-white rounded">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 class="mb-2">
                                <i class="fas fa-chart-line me-3"></i>Reporte Académico General
                            </h1>
                            <p class="mb-0">
                                <i class="fas fa-school me-2"></i>{{ $metadata['institution_name'] }}
                            </p>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">
                                <i class="fas fa-calendar me-2"></i>Generado: {{ $metadata['generated_at'] }}
                            </p>
                            <button onclick="window.print()" class="btn btn-light btn-sm">
                                <i class="fas fa-print me-1"></i>Imprimir
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Estadísticas resumen -->
            <div class="row mb-4">
                <div class="col-md-3 col-6">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h2 class="display-6">{{ $metadata['total_students'] }}</h2>
                            <p class="mb-0">
                                <i class="fas fa-users me-1"></i>Estudiantes
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <h2 class="display-6">{{ $metadata['total_courses'] }}</h2>
                            <p class="mb-0">
                                <i class="fas fa-book me-1"></i>Cursos
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card bg-warning text-white">
                        <div class="card-body text-center">
                            <h2 class="display-6">{{ $metadata['total_subjects'] }}</h2>
                            <p class="mb-0">
                                <i class="fas fa-book-open me-1"></i>Materias
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card bg-purple text-white">
                        <div class="card-body text-center">
                            <h2 class="display-6">{{ $metadata['total_academic_years'] }}</h2>
                            <p class="mb-0">
                                <i class="fas fa-calendar-alt me-1"></i>Años Académicos
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Información de parámetros -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-filter me-2"></i>Parámetros Aplicados
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>ID Institución:</strong><br>
                            <code>{{ $params['company_id'] }}</code>
                        </div>
                        <div class="col-md-3">
                            <strong>Nivel Educativo:</strong><br>
                            {{ $params['educational_level_order'] }}
                        </div>
                        <div class="col-md-3">
                            <strong>Curso:</strong><br>
                            {{ $params['course_order'] }}
                        </div>
                        <div class="col-md-3">
                            <strong>Paralelo:</strong><br>
                            {{ $params['parallel_order'] }}
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Contenido del reporte -->
            @forelse($reportData as $institution)
                @foreach($institution['academic_years'] as $academicYear)
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-calendar-alt me-2"></i>{{ $academicYear['name'] }}
                            </h5>
                            <span class="badge bg-light text-primary">
                                {{ count($academicYear['courses']) }} cursos
                            </span>
                        </div>
                        <div class="card-body">
                            @foreach($academicYear['courses'] as $course)
                                <div class="card mb-3 border">
                                    <div class="card-header bg-light">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h5 class="mb-1">
                                                    <i class="fas fa-book me-2 text-primary"></i>
                                                    {{ $course['info']['name'] }}
                                                </h5>
                                                <div class="small text-muted">
                                                    <span class="me-3">
                                                        <i class="fas fa-layer-group me-1"></i>
                                                        Paralelo: {{ $course['info']['parallel'] }}
                                                    </span>
                                                    <span class="me-3">
                                                        <i class="fas fa-users me-1"></i>
                                                        {{ $course['students_count'] }} estudiantes
                                                    </span>
                                                    <span>
                                                        <i class="fas fa-user-tie me-1"></i>
                                                        Tutor: {{ $course['info']['tutor'] }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <div class="badge bg-primary">
                                                    {{ $course['info']['section'] }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <!-- Información del curso -->
                                        <div class="row mb-3">
                                            <div class="col-md-4">
                                                <div class="card">
                                                    <div class="card-body">
                                                        <h6 class="card-title">
                                                            <i class="fas fa-info-circle me-2 text-info"></i>Información
                                                        </h6>
                                                        <div class="small">
                                                            <p class="mb-1">
                                                                <strong>Modalidad:</strong> {{ $course['info']['modality'] }}
                                                            </p>
                                                            <p class="mb-1">
                                                                <strong>Tutor:</strong> {{ $course['info']['tutor'] }}
                                                            </p>
                                                            <p class="mb-1">
                                                                <strong>Email tutor:</strong> {{ $course['info']['tutor_email'] }}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <div class="card">
                                                    <div class="card-body">
                                                        <h6 class="card-title">
                                                            <i class="fas fa-chart-pie me-2 text-warning"></i>Estadísticas
                                                        </h6>
                                                        <div class="small">
                                                            <p class="mb-1">
                                                                <strong>Total materias:</strong> {{ $course['info']['total_subjects'] }}
                                                            </p>
                                                            <p class="mb-1">
                                                                <strong>Inputs educativos:</strong> {{ $course['info']['total_inputs'] }}
                                                            </p>
                                                            <p class="mb-1">
                                                                <strong>Total estudiantes:</strong> {{ $course['students_count'] }}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <div class="card">
                                                    <div class="card-body">
                                                        <h6 class="card-title">
                                                            <i class="fas fa-list-alt me-2 text-success"></i>Tipos de Materias
                                                        </h6>
                                                        <div class="small">
                                                            <p class="mb-1">
                                                                <span class="badge bg-primary me-1">
                                                                    {{ $course['subject_types']['quantitative'] }}
                                                                </span>
                                                                Cuantitativas
                                                            </p>
                                                            <p class="mb-1">
                                                                <span class="badge bg-success me-1">
                                                                    {{ $course['subject_types']['qualitative'] }}
                                                                </span>
                                                                Cualitativas
                                                            </p>
                                                            <p class="mb-1">
                                                                <span class="badge bg-warning me-1">
                                                                    {{ $course['subject_types']['behavior'] }}
                                                                </span>
                                                                Comportamiento
                                                            </p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Lista de materias -->
                                        <h6 class="mb-3">
                                            <i class="fas fa-book-open me-2"></i>Materias del Curso
                                        </h6>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th width="30%">Materia</th>
                                                        <th width="15%">Código</th>
                                                        <th width="15%">Tipo</th>
                                                        <th width="15%">Promedio</th>
                                                        <th width="10%">Comport.</th>
                                                        <th width="15%" class="text-center">Inputs</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($course['subjects_summary'] as $subject)
                                                        <tr>
                                                            <td>
                                                                <strong>{{ $subject['name'] }}</strong>
                                                            </td>
                                                            <td>
                                                                <code>{{ $subject['code'] }}</code>
                                                            </td>
                                                            <td>
                                                                @if($subject['is_behavior'])
                                                                    <span class="badge bg-warning">Comportamiento</span>
                                                                @elseif($subject['type'] === 'Cuantitativa' || $subject['type'] === 'quantitative')
                                                                    <span class="badge bg-primary">Cuantitativa</span>
                                                                @else
                                                                    <span class="badge bg-success">Cualitativa</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if($subject['is_average'])
                                                                    <i class="fas fa-check text-success"></i>
                                                                @else
                                                                    <i class="fas fa-times text-secondary"></i>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if($subject['is_behavior'])
                                                                    <i class="fas fa-check text-warning"></i>
                                                                @else
                                                                    <i class="fas fa-times text-secondary"></i>
                                                                @endif
                                                            </td>
                                                            <td class="text-center">
                                                                <span class="badge bg-info">{{ $subject['inputs_count'] }}</span>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @empty
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                        <h4>No hay datos disponibles</h4>
                        <p class="text-muted">No se encontró información con los filtros aplicados.</p>
                        <a href="{{ route('reports.index') }}" class="btn btn-primary">
                            <i class="fas fa-redo me-2"></i>Intentar con otros parámetros
                        </a>
                    </div>
                </div>
            @endforelse
            
            <!-- Botones de acción -->
            <div class="card">
                <div class="card-body text-center">
                    <div class="btn-group" role="group">
                        <a href="{{ route('reports.index') }}" class="btn btn-outline-primary">
                            <i class="fas fa-redo me-2"></i>Nuevo Reporte
                        </a>
                        <a href="{{ route('reports.matrix.index') }}" class="btn btn-success">
                <i class="fas fa-table me-2"></i>Ver como Matriz
            </a>
                        <a href="{{ route('reports.download', 'json') }}" class="btn btn-outline-success">
                            <i class="fas fa-download me-2"></i>Descargar JSON
                        </a>
                        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-home me-2"></i>Volver al Dashboard
                        </a>
                    </div>
                </div>
                
            </div>
           
        </div>
    </div>
</div>

<style>
@media print {
    .btn, .btn-group {
        display: none !important;
    }
    .card-header.bg-primary {
        background-color: #0d6efd !important;
        -webkit-print-color-adjust: exact;
    }
}
</style>
@endsection