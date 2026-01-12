@extends('layouts.app')

@section('title', 'Generar Reporte Académico')

@section('content')
<div class="container-fluid px-4">
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-chart-line me-2"></i>Generar Reporte Académico
                    </h4>
                </div>
                <div class="card-body">
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    
                    <form action="{{ route('reports.generate') }}" method="POST">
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
                                                <small class="form-text text-muted">Ejemplo: ff88b034-6419-40d4-bd8f-0c3fdd879dc3</small>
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
                                                <small class="form-text text-muted">1=Inicial, 2=Primaria, 3=Secundaria, etc.</small>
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
                                                <small class="form-text text-muted">Ej: 1=Primero, 6=Sexto</small>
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
                                                <small class="form-text text-muted">1=A, 2=B, 3=C, etc.</small>
                                            </div>
                                        </div>
                                        
                                        <div class="row mt-3">
                                            <div class="col-md-12">
                                                <div class="form-check">
                                                    <input class="form-check-input" 
                                                           type="checkbox" 
                                                           id="include_educational_inputs" 
                                                           name="include_educational_inputs" 
                                                           value="1"
                                                           {{ old('include_educational_inputs') ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="include_educational_inputs">
                                                        <i class="fas fa-list-check me-1"></i>
                                                        Incluir inputs educativos en el reporte
                                                    </label>
                                                    <small class="form-text text-muted d-block">
                                                        Si se marca, se incluirán los detalles de todos los inputs educativos (puede aumentar el tiempo de carga)
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <div class="card">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">
                                            <i class="fas fa-info-circle me-2"></i>Información Adicional
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="alert alert-info">
                                            <h6 class="alert-heading">
                                                <i class="fas fa-lightbulb me-2"></i>¿Cómo obtener los parámetros?
                                            </h6>
                                            <ul class="mb-0">
                                                <li><strong>ID de la Institución:</strong> Se obtiene del sistema administrativo o de la base de datos</li>
                                                <li><strong>Nivel Educativo:</strong> Corresponde al nivel (1=Inicial, 2=Primaria, 3=Secundaria, etc.)</li>
                                                <li><strong>Curso/Grado:</strong> Número del curso o grado (1=Primero, 6=Sexto, etc.)</li>
                                                <li><strong>Paralelo:</strong> Número que identifica el paralelo (1=A, 2=B, 3=C, etc.)</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-md-12 text-center">
                                <button type="submit" class="btn btn-primary btn-lg px-5">
                                    <i class="fas fa-play me-2"></i>Generar Reporte
                                </button>
                                <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-lg px-5 ms-2">
                                    <i class="fas fa-arrow-left me-2"></i>Volver al Dashboard
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection