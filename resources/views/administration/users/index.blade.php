@extends('administration.layout')

@section('title', 'Gestión de Usuarios')

@section('content')
<style>
    .stats { 
        display: grid; 
        grid-template-columns: repeat(4, 1fr); 
        gap: 15px; 
        margin-bottom: 20px; 
    }
    .stat-card { 
        background: white; 
        padding: 20px; 
        border-radius: 8px; 
        border-left: 4px solid #007bff;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .stat-card.success { border-left-color: #28a745; }
    .stat-card.info { border-left-color: #17a2b8; }
    .stat-card.warning { border-left-color: #ffc107; }
    .main-card { 
        background: white; 
        border-radius: 8px; 
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        overflow: hidden;
    }
    .card-header { 
        background: #f8f9fa; 
        padding: 15px 20px; 
        border-bottom: 1px solid #dee2e6;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .card-body { padding: 20px; }
    .search-box { 
        display: flex; 
        gap: 10px; 
        align-items: center;
    }
    .table { 
        width: 100%; 
        border-collapse: collapse; 
        margin-bottom: 20px;
    }
    .table th, .table td { 
        padding: 12px; 
        text-align: left; 
        border-bottom: 1px solid #dee2e6;
    }
    .table th { 
        background: #f8f9fa; 
        font-weight: 600;
    }
    .btn { 
        padding: 8px 16px; 
        border: none; 
        border-radius: 4px; 
        cursor: pointer; 
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 14px;
    }
    .btn-primary { background: #007bff; color: white; }
    .btn-outline-primary { background: white; color: #007bff; border: 1px solid #007bff; }
    .btn-outline-danger { background: white; color: #dc3545; border: 1px solid #dc3545; }
    .btn-sm { padding: 6px 12px; font-size: 12px; }
    .badge { 
        padding: 4px 8px; 
        border-radius: 4px; 
        font-size: 12px; 
        font-weight: 500;
    }
    .badge-primary { background: #007bff; color: white; }
    .badge-success { background: #28a745; color: white; }
    .badge-danger { background: #dc3545; color: white; }
    .badge-warning { background: #ffc107; color: #212529; }
    .badge-info { background: #17a2b8; color: white; }
    .badge-secondary { background: #6c757d; color: white; }
    .pagination { 
        display: flex; 
        gap: 5px; 
        list-style: none; 
        padding: 0; 
        margin: 0;
    }
    .page-item {  }
    .page-link { 
        padding: 8px 12px; 
        border: 1px solid #dee2e6; 
        background: white; 
        color: #007bff;
        text-decoration: none;
        border-radius: 4px;
    }
    .page-item.active .page-link { 
        background: #007bff; 
        color: white; 
        border-color: #007bff;
    }
    .page-item.disabled .page-link { 
        color: #6c757d; 
        pointer-events: none;
    }
    .user-avatar { 
        width: 40px; 
        height: 40px; 
        border-radius: 50%; 
        margin-right: 10px;
    }
    .empty-state { 
        text-align: center; 
        padding: 40px; 
        color: #6c757d;
    }
    .btn-group { display: flex; gap: 5px; }
    .form-control { 
        padding: 8px 12px; 
        border: 1px solid #ced4da; 
        border-radius: 4px;
    }
    .input-group { display: flex; }
    .text-muted { color: #6c757d !important; }
    .text-center { text-align: center; }
    .align-middle { vertical-align: middle; }
    .d-flex { display: flex; }
    .justify-content-between { justify-content: space-between; }
    .align-items-center { align-items: center; }
    .mr-2 { margin-right: 8px; }
    .ml-2 { margin-left: 8px; }
    .mb-0 { margin-bottom: 0; }
    .mb-1 { margin-bottom: 4px; }
    .mb-3 { margin-bottom: 12px; }
    .mb-4 { margin-bottom: 16px; }
    .mt-4 { margin-top: 16px; }
    .h3 { font-size: 24px; margin: 0; }
    .h5 { font-size: 18px; margin: 0; }
    .small { font-size: 12px; }
    .font-weight-bold { font-weight: 600; }
    .table-responsive { overflow-x: auto; }
</style>

<div class="container-fluid">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 text-gray-800">
                <i class="fas fa-users text-primary me-2"></i>Gestión de Usuarios
            </h1>
            <p class="text-muted mb-0">Administra los usuarios del sistema</p>
        </div>
        <a href="{{ route('administration.users.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Nuevo Usuario
        </a>
    </div>

    <!-- Estadísticas -->
    @if(count($users) > 0 && isset($pagination['total']))
    <div class="stats">
        <div class="stat-card">
            <div class="small font-weight-bold text-muted">TOTAL USUARIOS</div>
            <div class="h5 font-weight-bold">{{ $pagination['total'] }}</div>
        </div>
        <div class="stat-card success">
            <div class="small font-weight-bold text-muted">USUARIOS ACTIVOS</div>
            <div class="h5 font-weight-bold">{{ collect($users)->where('active', true)->count() }}</div>
        </div>
        <div class="stat-card info">
            <div class="small font-weight-bold text-muted">EMAILS VERIFICADOS</div>
            <div class="h5 font-weight-bold">{{ collect($users)->where('email_verified_at', '!=', null)->count() }}</div>
        </div>
        <div class="stat-card warning">
            <div class="small font-weight-bold text-muted">PÁGINA ACTUAL</div>
            <div class="h5 font-weight-bold">{{ $pagination['current_page'] }}/{{ $pagination['last_page'] }}</div>
        </div>
    </div>
    @endif

    <!-- Card Principal -->
    <div class="main-card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-list text-primary me-2"></i>Lista de Usuarios
                @if(count($users) > 0)
                    <span class="badge badge-primary ml-2">
                        {{ $pagination['from'] }}-{{ $pagination['to'] }} de {{ $pagination['total'] }}
                    </span>
                @endif
            </h5>
            
            <div class="search-box">
                <form action="{{ route('administration.users.index') }}" method="GET" class="d-flex align-items-center gap-2">
                    <div class="input-group">
                        <input type="text" 
                               name="search" 
                               class="form-control" 
                               placeholder="Buscar..."
                               value="{{ request('search') }}"
                               style="width: 200px;">
                        <button class="btn btn-primary ml-1" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                        @if(request('search'))
                        <a href="{{ route('administration.users.index') }}" class="btn btn-secondary ml-1">
                            <i class="fas fa-times"></i>
                        </a>
                        @endif
                    </div>
                    <select name="pageSize" class="form-control" onchange="this.form.submit()" style="width: auto;">
                        <option value="10" {{ request('pageSize', 10) == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ request('pageSize') == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ request('pageSize') == 50 ? 'selected' : '' }}>50</option>
                    </select>
                </form>
            </div>
        </div>

        <div class="card-body">
            @if(count($users) > 0)
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Email</th>
                                <th>Roles</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Verificación</th>
                                <th class="text-center">Compañías</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $user)
                            <tr>
                                <td class="align-middle">
                                    <div class="d-flex align-items-center">
                                        <img src="{{ $user['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&background=007bff&color=fff' }}" 
                                             alt="{{ $user['name'] }}" 
                                             class="user-avatar">
                                        <div>
                                            <strong>{{ $user['name'] }}</strong>
                                            <br>
                                            <small class="text-muted">ID: {{ substr($user['id'], 0, 8) }}...</small>
                                        </div>
                                    </div>
                                </td>
                                
                                <td class="align-middle">{{ $user['email'] }}</td>
                                
                                <td class="align-middle">
                                    @foreach($user['roles'] ?? [] as $role)
                                        <span class="badge badge-info mb-1">{{ $role['name'] }}</span>
                                    @endforeach
                                    @if(empty($user['roles']))
                                        <span class="text-muted">Sin roles</span>
                                    @endif
                                </td>
                                
                                <td class="text-center align-middle">
                                    <span class="badge badge-{{ $user['active'] ? 'success' : 'danger' }}">
                                        {{ $user['active'] ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                
                                <td class="text-center align-middle">
                                    @if($user['email_verified_at'])
                                        <span class="badge badge-success">
                                            <i class="fas fa-check mr-2"></i>
                                            {{ \Carbon\Carbon::parse($user['email_verified_at'])->format('d/m/Y') }}
                                        </span>
                                    @else
                                        <span class="badge badge-warning">
                                            <i class="fas fa-clock mr-2"></i>
                                            Pendiente
                                        </span>
                                    @endif
                                </td>
                                
                                <td class="text-center align-middle">
                                    @if(isset($user['companies']) && count($user['companies']) > 0)
                                        <span class="badge badge-primary">
                                            {{ count($user['companies']) }}
                                        </span>
                                    @else
                                        <span class="badge badge-secondary">0</span>
                                    @endif
                                </td>
                                
                                <td class="text-center align-middle">
                                    <div class="btn-group">
                                        <a href="{{ route('administration.users.edit', $user['id']) }}" 
                                           class="btn btn-outline-primary btn-sm"
                                           title="Editar usuario">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" 
                                                class="btn btn-outline-danger btn-sm"
                                                title="Eliminar usuario"
                                                onclick="confirmDelete('{{ $user['id'] }}', '{{ $user['name'] }}')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                    
                                    <form id="delete-form-{{ $user['id'] }}" 
                                          action="{{ route('administration.users.destroy', $user['id']) }}" 
                                          method="POST" 
                                          class="d-none">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                @if(isset($pagination['last_page']) && $pagination['last_page'] > 1)
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <div class="text-muted">
                        Mostrando {{ $pagination['from'] }} a {{ $pagination['to'] }} de {{ $pagination['total'] }} registros
                    </div>
                    <nav>
                        <ul class="pagination">
                            <!-- Anterior -->
                            <li class="page-item {{ $pagination['current_page'] == 1 ? 'disabled' : '' }}">
                                <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $pagination['current_page'] - 1]) }}">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>

                            <!-- Páginas -->
                            @php
                                $current = $pagination['current_page'];
                                $last = $pagination['last_page'];
                                $start = max(1, $current - 2);
                                $end = min($last, $current + 2);
                            @endphp

                            @for($i = $start; $i <= $end; $i++)
                                <li class="page-item {{ $i == $current ? 'active' : '' }}">
                                    <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $i]) }}">{{ $i }}</a>
                                </li>
                            @endfor

                            <!-- Siguiente -->
                            <li class="page-item {{ $pagination['current_page'] == $pagination['last_page'] ? 'disabled' : '' }}">
                                <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $pagination['current_page'] + 1]) }}">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </div>
                @endif

            @else
                <!-- Estado vacío -->
                <div class="empty-state">
                    <i class="fas fa-users fa-3x mb-3"></i>
                    <h5>No se encontraron usuarios</h5>
                    <p class="mb-4">No hay usuarios registrados en el sistema.</p>
                    <a href="{{ route('administration.users.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus mr-2"></i>Crear Primer Usuario
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
function confirmDelete(userId, userName) {
    if (confirm('¿Está seguro de que desea eliminar al usuario "' + userName + '"? Esta acción no se puede deshacer.')) {
        document.getElementById('delete-form-' + userId).submit();
    }
}
</script>
@endsection