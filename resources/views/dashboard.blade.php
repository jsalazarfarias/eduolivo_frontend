@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    use Illuminate\Support\Str;
    
    // Asegurar que las variables sean arrays antes de usar count()
    $userRoles = is_array($userRoles ?? null) ? $userRoles : [];
    $companyIds = is_array($companyIds ?? null) ? $companyIds : [];
    $adminModules = is_array($adminModules ?? null) ? $adminModules : [];
    $companiesData = is_array($companiesData ?? null) ? $companiesData : [];
    
    // Contar solo si es array
    $userRolesCount = count($userRoles);
    $companyIdsCount = count($companyIds);
    $adminModulesCount = count($adminModules);
    
    // Obtener rol actual
    $currentRole = $currentRole ?? ($userRoles[0] ?? null);
@endphp

<div class="row">
    <div class="col-12">
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3>Bienvenido, {{ $user['name'] ?? 'Usuario' }}</h3>
                        <div class="d-flex align-items-center mt-2">
                            <!-- Información de compañía -->
                            <div class="me-4">
                                <span class="badge bg-primary">
                                    <i class="fas fa-building me-1"></i>
                                    {{ $currentCompanyName ?? 'Sin compañía' }}
                                </span>
                            </div>
                            
                            <!-- Selector de roles (si tiene más de uno) -->
                        @if(count($rolesForFrontend) > 1)
<div class="dropdown">
    <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" 
            id="roleDropdown" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fas fa-user-tag me-1"></i>
        {{ $currentRole ?? 'Seleccionar Rol' }}
    </button>
    <ul class="dropdown-menu" aria-labelledby="roleDropdown">
        @foreach($rolesForFrontend as $role)
            @if($role['is_active'] && $role['is_valid'])
            <li>
                <a class="dropdown-item change-role-item" href="#" 
                   data-role="{{ $role['name'] }}"
                   data-role-id="{{ $role['id'] }}">
                    @if($role['name'] === $currentRole)
                    <i class="fas fa-check text-success me-2"></i>
                    @endif
                    {{ $role['name'] }}
                </a>
            </li>
            @endif
        @endforeach
    </ul>
</div>
@elseif(count($rolesForFrontend) === 1)
<div>
    <span class="badge bg-secondary">
        <i class="fas fa-user-tag me-1"></i>
        {{ $rolesForFrontend[0]['name'] ?? 'Rol único' }}
    </span>
</div>
@endif
                            
                            <!-- Indicador de admin -->
                            @if($isAdmin ?? false)
                            <div class="ms-2">
                                <span class="badge bg-purple">
                                    <i class="fas fa-crown me-1"></i>Administrador
                                </span>
                            </div>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Botones de acción -->
                    <div class="d-flex gap-2">
                        <!-- Cambiar compañía (si tiene más de una) -->
                       @if($companyIdsCount > 1)
<div class="dropdown">
    <button class="btn btn-outline-primary dropdown-toggle" type="button" 
            id="companyDropdown" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fas fa-sync-alt me-1"></i>Cambiar Compañía
    </button>
    <ul class="dropdown-menu" aria-labelledby="companyDropdown">
        @foreach($companiesData as $company)
        <li>
            <a class="dropdown-item" href="{{ route('company.switch', $company['id'] ?? '#') }}">
                @if(($company['id'] ?? '') === ($currentCompanyId ?? ''))
                <i class="fas fa-check text-success me-2"></i>
                @endif
                <div class="d-flex align-items-center">
                    @if(!empty($company['logo']))
                    <img src="{{ asset('storage/' . $company['logo']) }}" 
                         alt="{{ $company['name'] ?? 'Compañía' }}" 
                         class="rounded me-2" style="width: 20px; height: 20px;">
                    @endif
                    <span>{{ $company['name'] ?? 'Compañía' }}</span>
                </div>
            </a>
        </li>
        @endforeach
    </ul>
</div>
@endif
                        
                       <!-- Panel de Administración -->
@php
    $adminRoles = ['Administrator', 'Administrador', 'Admin', 'Super Admin'];
    $showAdminPanel = in_array($currentRole ?? '', $adminRoles);
@endphp

@if($showAdminPanel)
<div>
    <a href="{{ route('administration.dashboard') }}" class="btn btn-purple">
        <i class="fas fa-cogs me-2"></i>Panel de Administración
    </a>
</div>
@endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Estadísticas rápidas -->
<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-success hover-shadow">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1">Estudiantes</h6>
                        <h2 class="card-text mb-0">{{ $stats['students'] ?? 0 }}</h2>
                        <small class="opacity-75">
                            @if(($stats['students'] ?? 0) > 0)
                            <i class="fas fa-arrow-up me-1"></i>Activos
                            @else
                            Sin registros
                            @endif
                        </small>
                    </div>
                    <div class="display-5">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <a href="{{ route('students.index') }}" class="btn btn-outline-light btn-sm w-100">
                        <i class="fas fa-arrow-right me-1"></i> Gestionar
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card text-white bg-info hover-shadow">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1">Docentes</h6>
                        <h2 class="card-text mb-0">{{ $stats['teachers'] ?? 0 }}</h2>
                        <small class="opacity-75">
                            @if(($stats['teachers'] ?? 0) > 0)
                            <i class="fas fa-chalkboard me-1"></i>Activos
                            @else
                            Sin registros
                            @endif
                        </small>
                    </div>
                    <div class="display-5">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <a href="{{ route('teachers.index') }}" class="btn btn-outline-light btn-sm w-100">
                        <i class="fas fa-arrow-right me-1"></i> Gestionar
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card text-white bg-warning hover-shadow">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1">Cursos</h6>
                        <h2 class="card-text mb-0">{{ $stats['courses'] ?? 0 }}</h2>
                        <small class="opacity-75">
                            @if(($stats['courses'] ?? 0) > 0)
                            <i class="fas fa-book-open me-1"></i>Activos
                            @else
                            Sin registros
                            @endif
                        </small>
                    </div>
                    <div class="display-5">
                        <i class="fas fa-book"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <a href="{{ route('courses.index') }}" class="btn btn-outline-light btn-sm w-100">
                        <i class="fas fa-arrow-right me-1"></i> Gestionar
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card text-white bg-primary hover-shadow">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1">Compañía</h6>
                        <h6 class="card-text mb-1">
                            @if($currentCompanyName ?? false)
                                {{ Str::limit($currentCompanyName, 20) }}
                            @else
                                No seleccionada
                            @endif
                        </h6>
                        <small class="opacity-75">
                            <i class="fas fa-layer-group me-1"></i>
                            {{ $companyIdsCount }} disponible(s)
                        </small>
                    </div>
                    <div class="display-5">
                        <i class="fas fa-building"></i>
                    </div>
                </div>
                @if($companyIdsCount > 1)
                <div class="mt-3">
                    <a href="{{ route('company.select') }}" class="btn btn-outline-light btn-sm w-100">
                        <i class="fas fa-sync-alt me-1"></i> Cambiar
                    </a>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Acciones rápidas - Versión simplificada -->
<!-- Acciones rápidas - Versión simplificada -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">
                    <i class="fas fa-bolt text-warning me-2"></i>Acciones Rápidas
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <!-- Estudiantes -->
                    <div class="col-md-2 col-6 mb-3">
                        <a href="{{ url('/students') }}" class="btn btn-outline-primary w-100">
                            <i class="fas fa-users fa-lg mb-2"></i>
                            <br>
                            <small>Estudiantes</small>
                        </a>
                    </div>
                    
                    <!-- Docentes -->
                    <div class="col-md-2 col-6 mb-3">
                        <a href="{{ url('/teachers') }}" class="btn btn-outline-success w-100">
                            <i class="fas fa-chalkboard-teacher fa-lg mb-2"></i>
                            <br>
                            <small>Docentes</small>
                        </a>
                    </div>
                    
                    <!-- Cursos -->
                    <div class="col-md-2 col-6 mb-3">
                        <a href="{{ url('/courses') }}" class="btn btn-outline-info w-100">
                            <i class="fas fa-book fa-lg mb-2"></i>
                            <br>
                            <small>Cursos</small>
                        </a>
                    </div>
                    
                    <!-- REPORTES ACADÉMICOS (NUEVO) -->
                    <!-- REPORTES ACADÉMICOS - Dos tipos -->
<div class="col-md-2 col-6 mb-3">
    <div class="dropdown">
        <button class="btn btn-outline-danger w-100 dropdown-toggle" type="button" 
                data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fas fa-chart-line fa-lg mb-2"></i>
            <br>
            <small>Reportes</small>
        </button>
        <ul class="dropdown-menu" style="width: 100%;">
            <li>
                <a class="dropdown-item" href="{{ route('reports.index') }}">
                    <i class="fas fa-chart-bar text-primary me-2"></i>
                    Reporte General
                    <small class="d-block text-muted">Vista general de cursos y materias</small>
                </a>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li>
                <a class="dropdown-item" href="{{ route('reports.matrix.index') }}">
                    <i class="fas fa-table text-success me-2"></i>
                    Reporte Matricial
                    <small class="d-block text-muted">Estudiantes vs Materias (matriz)</small>
                </a>
            </li>
            <li><a class="dropdown-item" href="{{ route('reports.matrix-letter.index') }}">
            <i class="fas fa-font me-2"></i>Matriz en Letras
        </a></li>
        </ul>
    </div>
</div>
                    
                    <!-- Administración (solo para admins) -->
                    @if($isAdmin ?? false)
                    <div class="col-md-2 col-6 mb-3">
                        <a href="{{ url('/administration') }}" class="btn btn-outline-warning w-100">
                            <i class="fas fa-cogs fa-lg mb-2"></i>
                            <br>
                            <small>Administración</small>
                        </a>
                    </div>
                    @endif
                    
                    <!-- Cambiar compañía (si tiene más de una) -->
                    @if($companyIdsCount > 1)
                    <div class="col-md-2 col-6 mb-3">
                        <a href="{{ url('/company/select') }}" class="btn btn-outline-dark w-100">
                            <i class="fas fa-building fa-lg mb-2"></i>
                            <br>
                            <small>Compañías</small>
                        </a>
                    </div>
                    @endif
                    
                    <!-- Perfil -->
                    <div class="col-md-2 col-6 mb-3">
                        <a href="{{ url('/profile') }}" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-user fa-lg mb-2"></i>
                            <br>
                            <small>Mi Perfil</small>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sección de Administración (solo para admins) -->
@if(($isAdmin ?? false) && $adminModulesCount > 0)
<div class="row mt-4">
    <div class="col-12">
        <div class="card border-purple">
            <div class="card-header bg-purple text-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-cogs me-2"></i>Módulos de Administración
                </h5>
                <span class="badge bg-light text-purple">{{ $adminModulesCount }} módulos</span>
            </div>
            <div class="card-body">
                <div class="row">
                    @foreach($adminModules as $key => $module)
                    <div class="col-md-3 mb-3">
                        <div class="card h-100 admin-module-card">
                            <div class="card-body text-center">
                                <div class="mb-3">
                                    <i class="{{ $module['icon'] ?? 'fas fa-cube' }} fa-2x text-purple"></i>
                                </div>
                                <h6 class="card-title">{{ $module['name'] ?? 'Módulo' }}</h6>
                                <p class="card-text small text-muted">
                                    {{ $module['description'] ?? 'Gestión del módulo' }}
                                </p>
                                <a href="{{ route($module['route'] ?? '#') }}" 
                                   class="btn btn-outline-purple btn-sm w-100">
                                    <i class="fas fa-external-link-alt me-1"></i>Acceder
                                </a>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                
                <div class="text-center mt-4 pt-3 border-top">
                    <a href="{{ route('administration.dashboard') }}" class="btn btn-purple btn-lg px-4">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard Completo
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<!-- Modal para cambiar rol -->
<div class="modal fade" id="roleChangeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fas fa-user-tag me-2"></i>Cambiar Rol
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>¿Está seguro que desea cambiar su rol a <strong id="selectedRoleName"></strong>?</p>
                <p class="text-muted small">Esta acción afectará los permisos y vistas disponibles.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="confirmRoleChange">
                    <i class="fas fa-check me-1"></i>Cambiar Rol
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Variable global para controlar el estado
window.isChangingRole = false;
window.selectedRole = null;

// Función para cambiar rol
function changeRole(roleName) {
    if (window.isChangingRole) {
        console.log('Ya hay un cambio de rol en proceso');
        return;
    }
    
    const currentRole = '{{ $currentRole ?? "" }}';
    if (roleName === currentRole) {
        showNotification('info', 'Rol actual', 'Ya te encuentras en este rol');
        return;
    }
    
    window.selectedRole = roleName;
    document.getElementById('selectedRoleName').textContent = roleName;
    
    const modal = new bootstrap.Modal(document.getElementById('roleChangeModal'));
    modal.show();
}

// Configurar eventos cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('Dashboard cargado - Rol actual: {{ $currentRole ?? "Ninguno" }}');
    
    // Configurar clics en los botones de cambio de rol
    document.querySelectorAll('[data-change-role]').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const role = this.getAttribute('data-role');
            console.log('Rol seleccionado:', role);
            changeRole(role);
        });
    });
    
    // También manejar clics en items del dropdown si usas otra estructura
    document.querySelectorAll('.change-role-item').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const role = this.getAttribute('data-role');
            console.log('Rol seleccionado desde dropdown:', role);
            changeRole(role);
        });
    });
    
    // Confirmar cambio de rol
    document.getElementById('confirmRoleChange').addEventListener('click', function() {
        if (!window.selectedRole || window.isChangingRole) {
            showNotification('error', 'Error', 'No se seleccionó ningún rol');
            return;
        }
        
        window.isChangingRole = true;
        const button = this;
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Cambiando...';
        button.disabled = true;
        
        // Mostrar mensaje de carga en el modal
        const modalBody = document.querySelector('#roleChangeModal .modal-body');
        const originalModalBody = modalBody.innerHTML;
        modalBody.innerHTML = `
            <div class="text-center py-3">
                <div class="spinner-border text-primary mb-3" role="status">
                    <span class="visually-hidden">Cargando...</span>
                </div>
                <p>Cambiando rol a <strong>${window.selectedRole}</strong>...</p>
                <p class="text-muted small">Por favor espera</p>
            </div>
        `;
        
        // Deshabilitar botón de cerrar modal
        const closeButtons = document.querySelectorAll('#roleChangeModal .btn-close, #roleChangeModal .btn-secondary');
        closeButtons.forEach(btn => btn.disabled = true);
        
        // Realizar petición
        console.log('Enviando petición para cambiar rol a:', window.selectedRole);
        
        fetch('{{ route("role.change") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({role: window.selectedRole}),
            credentials: 'include' // Importante para mantener sesión
        })
        .then(response => {
            console.log('Respuesta recibida, status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Datos recibidos:', data);
            
            // Restaurar modal
            modalBody.innerHTML = originalModalBody;
            button.innerHTML = originalText;
            button.disabled = false;
            closeButtons.forEach(btn => btn.disabled = false);
            
            // Cerrar modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('roleChangeModal'));
            if (modal) modal.hide();
            
            if (data.success) {
                showNotification('success', 'Éxito', data.message);
                
                // Forzar recarga de la página después de un breve retraso
                setTimeout(() => {
                    console.log('Recargando página...');
                    // Usar location.reload con true para forzar recarga desde servidor
                    window.location.reload();
                }, 800);
                
            } else {
                showNotification('error', 'Error', data.message || 'Error al cambiar rol');
                window.isChangingRole = false;
            }
        })
        .catch(error => {
            console.error('Error en fetch:', error);
            
            // Restaurar modal
            modalBody.innerHTML = originalModalBody;
            button.innerHTML = originalText;
            button.disabled = false;
            closeButtons.forEach(btn => btn.disabled = false);
            window.isChangingRole = false;
            
            showNotification('error', 'Error de conexión', 'No se pudo conectar con el servidor');
        });
    });
    
    // Cerrar modal al hacer clic fuera o presionar ESC
    document.getElementById('roleChangeModal').addEventListener('hidden.bs.modal', function() {
        window.isChangingRole = false;
    });
});

// Función mejorada para mostrar notificaciones
function showNotification(type, title, message) {
    console.log(`[${type.toUpperCase()}] ${title}: ${message}`);
    
    // Intentar usar Toastr si está disponible
    if (typeof toastr !== 'undefined') {
        toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: 'toast-top-right',
            timeOut: 5000,
            extendedTimeOut: 2000,
            preventDuplicates: true
        };
        
        switch(type) {
            case 'success':
                toastr.success(message, title);
                break;
            case 'error':
                toastr.error(message, title);
                break;
            case 'warning':
                toastr.warning(message, title);
                break;
            case 'info':
                toastr.info(message, title);
                break;
        }
    } else {
        // Crear notificación Bootstrap
        const notificationId = 'notification-' + Date.now();
        const notificationHtml = `
            <div id="${notificationId}" class="toast align-items-center text-white bg-${type} border-0 position-fixed top-0 end-0 m-3" 
                 role="alert" aria-live="assertive" aria-atomic="true" style="z-index: 9999; min-width: 300px;">
                <div class="d-flex">
                    <div class="toast-body">
                        <strong>${title}:</strong> ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', notificationHtml);
        const toastElement = document.getElementById(notificationId);
        const toast = new bootstrap.Toast(toastElement, { delay: 5000 });
        toast.show();
        
        // Auto-remover
        toastElement.addEventListener('hidden.bs.toast', function() {
            this.remove();
        });
    }
}

// Forzar recarga si hay parámetro en URL
if (window.location.search.includes('role_changed=true')) {
    console.log('Rol cambiado, mostrando notificación...');
    showNotification('success', 'Rol actualizado', 'Tu rol ha sido cambiado exitosamente');
    
    // Limpiar parámetro de URL
    const url = new URL(window.location);
    url.searchParams.delete('role_changed');
    window.history.replaceState({}, document.title, url.toString());
}
</script>
@endsection