@extends('layouts.app')

@section('title', 'Generar Reporte Matricial en Letras')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-font me-2"></i>Generar Reporte Matricial en Letras
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('reports.matrix-letter.generate') }}" method="POST" id="reportForm">
                        @csrf
                        
                        @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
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
                        
                        <!-- Campo para ID de Institución -->
                        <div class="mb-3">
                            <label for="company_id" class="form-label">
                                <i class="fas fa-university me-1"></i>ID de Institución (UUID)
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="company_id" 
                                   name="company_id" 
                                   value="{{ old('company_id', '07452357-2c96-4dcc-b1b8-a3e353490d09') }}"
                                   placeholder="Ej: 07452357-2c96-4dcc-b1b8-a3e353490d09"
                                   required
                                   onchange="loadAcademicYears()">
                            <small class="form-text text-muted">
                                Ingresa el UUID de la institución
                            </small>
                            @error('company_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <!-- Select para Año Académico -->
                        <div class="mb-3">
                            <label for="academic_year_id" class="form-label">
                                <i class="fas fa-calendar-alt me-1"></i>Año Académico
                            </label>
                            <select class="form-select" 
                                    id="academic_year_id" 
                                    name="academic_year_id" 
                                    required
                                    disabled>
                                <option value="">Primero ingresa el ID de la institución</option>
                            </select>
                            <div class="form-text">
                                <span id="academicYearsStatus">Esperando ID de institución...</span>
                                <button type="button" class="btn btn-sm btn-outline-primary ms-2" onclick="loadAcademicYears()" id="refreshAcademicYears">
                                    <i class="fas fa-sync"></i> Actualizar
                                </button>
                            </div>
                            @error('academic_year_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <!-- Parámetros de nivel, curso y paralelo -->
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="educational_level_order" class="form-label">
                                    <i class="fas fa-graduation-cap me-1"></i>Nivel Educativo
                                </label>
                                <input type="number" 
                                       class="form-control" 
                                       id="educational_level_order" 
                                       name="educational_level_order" 
                                       value="{{ old('educational_level_order', 1) }}"
                                       min="1" 
                                       placeholder="Ej: 1"
                                       required>
                                <small class="form-text text-muted">Orden del nivel educativo</small>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="course_order" class="form-label">
                                    <i class="fas fa-book me-1"></i>Curso
                                </label>
                                <input type="number" 
                                       class="form-control" 
                                       id="course_order" 
                                       name="course_order" 
                                       value="{{ old('course_order', 1) }}"
                                       min="1" 
                                       placeholder="Ej: 1"
                                       required>
                                <small class="form-text text-muted">Orden del curso</small>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="parallel_order" class="form-label">
                                    <i class="fas fa-layer-group me-1"></i>Paralelo
                                </label>
                                <input type="number" 
                                       class="form-control" 
                                       id="parallel_order" 
                                       name="parallel_order" 
                                       value="{{ old('parallel_order', 1) }}"
                                       min="1" 
                                       placeholder="Ej: 1"
                                       required>
                                <small class="form-text text-muted">Orden del paralelo</small>
                            </div>
                        </div>
                        
                        <!-- Opciones del reporte -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label d-block">
                                    <i class="fas fa-cog me-1"></i>Opciones del Reporte
                                </label>
                                <div class="form-check">
                                    <input type="checkbox" 
                                           class="form-check-input" 
                                           id="use_behavior_legend" 
                                           name="use_behavior_legend" 
                                           value="1" 
                                           {{ old('use_behavior_legend', 1) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="use_behavior_legend">
                                        Usar leyenda de comportamiento
                                    </label>
                                    <small class="form-text d-block text-muted">
                                        Utiliza <code>general_behavior_average_legend</code>
                                    </small>
                                </div>
                                <div class="form-check">
                                    <input type="checkbox" 
                                           class="form-check-input" 
                                           id="include_educational_inputs" 
                                           name="include_educational_inputs" 
                                           value="1"
                                           {{ old('include_educational_inputs', 1) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="include_educational_inputs">
                                        Incluir insumos educativos
                                    </label>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label d-block">
                                    <i class="fas fa-vial me-1"></i>Modo Prueba
                                </label>
                                <div class="form-check">
                                    <input type="checkbox" 
                                           class="form-check-input" 
                                           id="test_mode" 
                                           name="test_mode" 
                                           value="1">
                                    <label class="form-check-label" for="test_mode">
                                        Usar datos de prueba
                                    </label>
                                </div>
                                <small class="form-text text-muted">
                                    Si marca esta opción, se usarán datos simulados
                                </small>
                            </div>
                        </div>
                        
                        <!-- Botones de acción -->
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="button" class="btn btn-outline-info me-md-2" onclick="loadTestData()">
                                <i class="fas fa-vial me-2"></i>Cargar Datos de Prueba
                            </button>
                            <button type="reset" class="btn btn-outline-secondary me-md-2">
                                <i class="fas fa-eraser me-2"></i>Limpiar
                            </button>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="fas fa-cogs me-2"></i>Generar Reporte
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Variable global para almacenar años académicos
let academicYears = [];

// Función para obtener el token CSRF de manera segura
function getCsrfToken() {
    // Primero intenta obtener del meta tag
    const metaTag = document.querySelector('meta[name="csrf-token"]');
    if (metaTag && metaTag.content) {
        return metaTag.content;
    }
    
    // Si no está en meta tag, intenta obtener del input hidden
    const csrfInput = document.querySelector('input[name="_token"]');
    if (csrfInput && csrfInput.value) {
        return csrfInput.value;
    }
    
    // Si aún no está, intenta obtener de los headers del formulario
    const form = document.getElementById('reportForm');
    if (form) {
        const formToken = form.querySelector('input[name="_token"]');
        if (formToken && formToken.value) {
            return formToken.value;
        }
    }
    
    console.warn('CSRF token no encontrado en la página');
    return '';
}

// Cargar años académicos desde la API
async function loadAcademicYears() {
    const companyId = document.getElementById('company_id').value.trim();
    const select = document.getElementById('academic_year_id');
    const status = document.getElementById('academicYearsStatus');
    const refreshBtn = document.getElementById('refreshAcademicYears');
    const submitBtn = document.getElementById('submitBtn');
    
    console.log('loadAcademicYears called with company_id:', companyId);
    
    if (!companyId) {
        status.innerHTML = '<span class="text-danger">Por favor ingresa un ID de institución</span>';
        select.innerHTML = '<option value="">Primero ingresa el ID de la institución</option>';
        select.disabled = true;
        return;
    }
    
    // Validar formato UUID
    const uuidPattern = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;
    if (!uuidPattern.test(companyId)) {
        status.innerHTML = '<span class="text-danger">ID de institución inválido</span>';
        select.innerHTML = '<option value="">ID de institución inválido</option>';
        select.disabled = true;
        return;
    }
    
    // Mostrar carga
    status.innerHTML = '<span class="text-info"><i class="fas fa-spinner fa-spin me-1"></i>Cargando años académicos...</span>';
    select.disabled = true;
    refreshBtn.disabled = true;
    if (submitBtn) submitBtn.disabled = true;
    
    try {
        console.log('Fetching academic years from API for company_id:', companyId);
        
        // Obtener token CSRF
        const csrfToken = getCsrfToken();
        console.log('CSRF Token obtenido:', csrfToken ? 'Sí' : 'No');
        
        const headers = {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        };
        
        // Solo agregar CSRF token si existe
        if (csrfToken) {
            headers['X-CSRF-TOKEN'] = csrfToken;
        }
        
        // Hacer petición a la API
        const response = await fetch(`/api/academic-years?company_id=${encodeURIComponent(companyId)}`, {
            method: 'GET',
            headers: headers,
            credentials: 'include' // Importante para enviar cookies de sesión
        });
        
        console.log('API Response status:', response.status, response.statusText);
        
        if (!response.ok) {
            let errorMessage = `Error ${response.status}: ${response.statusText}`;
            
            if (response.status === 401) {
                errorMessage = 'Sesión expirada. Por favor recarga la página e inicia sesión nuevamente.';
            } else if (response.status === 419) {
                errorMessage = 'Token CSRF inválido o expirado. Por favor recarga la página.';
            }
            
            try {
                const errorData = await response.json();
                if (errorData.message) {
                    errorMessage = errorData.message;
                }
            } catch (e) {
                // Si no se puede parsear JSON, usar el texto plano
                const errorText = await response.text();
                console.error('API Error text:', errorText);
            }
            
            throw new Error(errorMessage);
        }
        
        const data = await response.json();
        console.log('API Response data:', data);
        
        if (data.status === 200 && data.data && data.data.data) {
            academicYears = data.data.data;
            console.log('Academic years loaded:', academicYears.length, 'items');
            
            if (academicYears.length === 0) {
                status.innerHTML = '<span class="text-warning">No se encontraron años académicos para esta institución</span>';
                select.innerHTML = '<option value="">No hay años académicos disponibles</option>';
            } else {
                // Ordenar por fecha de inicio (más reciente primero)
                academicYears.sort((a, b) => new Date(b.start_date) - new Date(a.start_date));
                
                // Llenar el select
                select.innerHTML = '<option value="">Selecciona un año académico</option>';
                academicYears.forEach(year => {
                    const option = document.createElement('option');
                    option.value = year.id;
                    option.textContent = `${year.name} (${formatDate(year.start_date)} - ${formatDate(year.end_date)})`;
                    if (year.is_active) {
                        option.textContent += ' ✓ ACTUAL';
                        option.dataset.active = 'true';
                    }
                    select.appendChild(option);
                });
                
                // Seleccionar el año activo por defecto
                const activeYear = academicYears.find(year => year.is_active);
                if (activeYear) {
                    select.value = activeYear.id;
                    console.log('Auto-selected active year:', activeYear.id, activeYear.name);
                }
                
                select.disabled = false;
                status.innerHTML = `<span class="text-success">${academicYears.length} año(s) académico(s) cargado(s)</span>`;
            }
        } else {
            console.error('Unexpected API response structure:', data);
            const errorMsg = data.message || 'Error inesperado en la respuesta de la API';
            throw new Error(errorMsg);
        }
    } catch (error) {
        console.error('Error loading academic years:', error);
        status.innerHTML = `<span class="text-danger">Error: ${error.message}</span>`;
        select.innerHTML = '<option value="">Error al cargar años académicos</option>';
        
        // Mostrar botón para recargar la página si es error de sesión o CSRF
        if (error.message.includes('Sesión expirada') || error.message.includes('Token CSRF')) {
            status.innerHTML += '<br><button class="btn btn-sm btn-warning mt-2" onclick="location.reload()"><i class="fas fa-redo me-1"></i>Recargar página</button>';
        }
    } finally {
        refreshBtn.disabled = false;
        if (submitBtn) submitBtn.disabled = false;
        console.log('loadAcademicYears finished');
    }
}

// Formatear fecha
function formatDate(dateString) {
    try {
        const date = new Date(dateString);
        if (isNaN(date.getTime())) {
            return 'Fecha inválida';
        }
        return date.toLocaleDateString('es-ES', {
            year: 'numeric',
            month: 'short'
        });
    } catch (e) {
        console.error('Error formatting date:', dateString, e);
        return 'Fecha inválida';
    }
}

// Cargar datos de prueba
function loadTestData() {
    // Primero, asegurarnos de que el formulario tenga el token CSRF
    const form = document.getElementById('reportForm');
    if (form && !form.querySelector('input[name="_token"]')) {
        const csrfToken = getCsrfToken();
        if (csrfToken) {
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = csrfToken;
            form.appendChild(csrfInput);
        }
    }
    
    // Cargar datos
    document.getElementById('company_id').value = '07452357-2c96-4dcc-b1b8-a3e353490d09';
    document.getElementById('educational_level_order').value = '1';
    document.getElementById('course_order').value = '1';
    document.getElementById('parallel_order').value = '1';
    document.getElementById('use_behavior_legend').checked = true;
    document.getElementById('include_educational_inputs').checked = true;
    
    // Simular carga de años académicos
    setTimeout(() => {
        loadAcademicYears();
    }, 500);
    
    alert('Datos de prueba cargados. Los años académicos se cargarán automáticamente.');
}

// Agregar token CSRF al formulario si no existe
function ensureCsrfToken() {
    const form = document.getElementById('reportForm');
    if (form) {
        const existingToken = form.querySelector('input[name="_token"]');
        if (!existingToken) {
            const csrfToken = getCsrfToken();
            if (csrfToken) {
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = csrfToken;
                form.appendChild(csrfInput);
                console.log('CSRF token agregado al formulario');
            }
        }
    }
}

// Cargar años académicos al cargar la página si ya hay un company_id
document.addEventListener('DOMContentLoaded', function() {
    console.log('Página cargada, verificando CSRF token...');
    
    // Asegurar que el formulario tenga token CSRF
    ensureCsrfToken();
    
    const companyId = document.getElementById('company_id').value;
    if (companyId) {
        loadAcademicYears();
    }
    
    // Validar formulario antes de enviar
    const form = document.getElementById('reportForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const academicYearId = document.getElementById('academic_year_id').value;
            const testMode = document.getElementById('test_mode');
            const isTestMode = testMode ? testMode.checked : false;
            
            if (!isTestMode && !academicYearId) {
                e.preventDefault();
                alert('Por favor selecciona un año académico o activa el modo prueba.');
                document.getElementById('academic_year_id').focus();
            }
        });
    }
});
</script>
@endsection