@extends('layouts.app')

@section('title', 'Reporte Matricial - Estudiantes vs Materias')

@section('content')
<div class="container-fluid px-4">
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-table me-2"></i>Reporte Matricial - Estudiantes vs Materias
                    </h4>
                    <small class="opacity-75">Visualiza el rendimiento completo de todos los estudiantes en una matriz</small>
                </div>
                <div class="card-body">
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    
                    <form action="{{ route('reports.matrix.generate') }}" method="POST">
                        @csrf
                        
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <div class="card">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">
                                            <i class="fas fa-filter me-2"></i>Parámetros del Reporte
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label for="company_id" class="form-label">
                                                    <i class="fas fa-building me-1"></i>ID de la Institución *
                                                </label>
                                                <input type="text" 
                                                       class="form-control @error('company_id') is-invalid @enderror" 
                                                       id="company_id" 
                                                       name="company_id"
                                                       value="{{ old('company_id', session('company_id', '')) }}"
                                                       placeholder="Ingrese el UUID de la institución"
                                                       required>
                                                @error('company_id')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            
                                            <div class="col-md-2">
                                                <label for="educational_level_order" class="form-label">
                                                    <i class="fas fa-graduation-cap me-1"></i>Nivel Educativo *
                                                </label>
                                                <input type="number" 
                                                       class="form-control @error('educational_level_order') is-invalid @enderror" 
                                                       id="educational_level_order" 
                                                       name="educational_level_order"
                                                       value="{{ old('educational_level_order', 2) }}"
                                                       min="1" max="10" step="1"
                                                       required>
                                                @error('educational_level_order')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            
                                            <div class="col-md-2">
                                                <label for="course_order" class="form-label">
                                                    <i class="fas fa-book me-1"></i>Curso/Grado *
                                                </label>
                                                <input type="number" 
                                                       class="form-control @error('course_order') is-invalid @enderror" 
                                                       id="course_order" 
                                                       name="course_order"
                                                       value="{{ old('course_order', 6) }}"
                                                       min="1" max="20" step="1"
                                                       required>
                                                @error('course_order')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            
                                            <div class="col-md-2">
                                                <label for="parallel_order" class="form-label">
                                                    <i class="fas fa-layer-group me-1"></i>Paralelo *
                                                </label>
                                                <input type="number" 
                                                       class="form-control @error('parallel_order') is-invalid @enderror" 
                                                       id="parallel_order" 
                                                       name="parallel_order"
                                                       value="{{ old('parallel_order', 1) }}"
                                                       min="1" max="10" step="1"
                                                       required>
                                                @error('parallel_order')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        
                                        <div class="row mt-3">
                                            <div class="col-md-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" 
                                                           type="checkbox" 
                                                           id="include_educational_inputs" 
                                                           name="include_educational_inputs" 
                                                           value="1"
                                                           {{ old('include_educational_inputs') ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="include_educational_inputs">
                                                        <i class="fas fa-list-check me-1"></i>
                                                        Incluir inputs educativos
                                                    </label>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" 
                                                           type="checkbox" 
                                                           id="show_averages" 
                                                           name="show_averages" 
                                                           value="1"
                                                           {{ old('show_averages', true) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="show_averages">
                                                        <i class="fas fa-calculator me-1"></i>
                                                        Mostrar promedios por materia
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12 text-center">
                                <button type="submit" class="btn btn-primary btn-lg px-5">
                                    <i class="fas fa-table me-2"></i>Generar Matriz
                                </button>
                                <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-lg px-5 ms-2">
                                    <i class="fas fa-chart-line me-2"></i>Reporte General
                                </a>
                                <a href="{{ route('dashboard') }}" class="btn btn-outline-dark btn-lg px-5 ms-2">
                                    <i class="fas fa-arrow-left me-2"></i>Dashboard
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Información sobre el reporte matricial -->
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-info-circle me-2"></i>¿Qué es el Reporte Matricial?
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="text-center mb-3">
                                <div class="display-4 text-primary">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                                <h5>Estudiantes en Filas</h5>
                                <p class="text-muted">Cada fila representa un estudiante con su información completa</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center mb-3">
                                <div class="display-4 text-success">
                                    <i class="fas fa-book-open"></i>
                                </div>
                                <h5>Materias en Columnas</h5>
                                <p class="text-muted">Cada columna muestra el rendimiento en una materia específica</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center mb-3">
                                <div class="display-4 text-warning">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                <h5>Análisis Completo</h5>
                                <p class="text-muted">Visualiza promedios, tendencias y comparativas fácilmente</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection