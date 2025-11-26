<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - Gestión Académica Multi-Institucional</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    @auth
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="{{ route('dashboard') }}">
                <i class="fas fa-graduation-cap"></i> 
                {{ session('current_institution.name') ?? 'Gestión Académica' }}
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    @if(auth()->check())
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a>
                        </li>
                        
                        @if(session('permissions') && in_array('students.view', session('permissions')))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('students.index') }}">Estudiantes</a>
                        </li>
                        @endif

                        @if(session('permissions') && in_array('teachers.view', session('permissions')))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('teachers.index') }}">Docentes</a>
                        </li>
                        @endif

                        @if(session('permissions') && in_array('courses.view', session('permissions')))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('courses.index') }}">Cursos</a>
                        </li>
                        @endif

                        @if(session('permissions') && in_array('institution.view', session('permissions')))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('institutions.index') }}">Instituciones</a>
                        </li>
                        @endif
                    @endif
                </ul>

                <ul class="navbar-nav ms-auto">
                    @if(count(session('user_institutions', [])) > 1)
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="institutionDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-building"></i> Cambiar Institución
                        </a>
                        <ul class="dropdown-menu">
                            @foreach(session('user_institutions', []) as $userInstitution)
                                <li>
                                    <a class="dropdown-item {{ session('current_institution.id') == $userInstitution['institution_id'] ? 'active' : '' }}"
                                       href="{{ route('institution.switch') }}"
                                       onclick="event.preventDefault(); document.getElementById('switch-form-{{ $userInstitution['institution_id'] }}').submit();">
                                        {{ $userInstitution['institution_name'] }}
                                        <small class="d-block text-muted">({{ $userInstitution['role'] }})</small>
                                    </a>
                                    <form id="switch-form-{{ $userInstitution['institution_id'] }}" 
                                          action="{{ route('institution.switch') }}" 
                                          method="POST" class="d-none">
                                        @csrf
                                        <input type="hidden" name="institution_id" value="{{ $userInstitution['institution_id'] }}">
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                    @endif

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> {{ session('user.name') }}
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#"><i class="fas fa-cog"></i> Perfil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="{{ route('logout') }}"
                                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                                </a>
                                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                    @csrf
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    @endauth

    <div class="container mt-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>