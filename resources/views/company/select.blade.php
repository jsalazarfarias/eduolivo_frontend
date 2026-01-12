<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seleccionar Centro educativo - Gestión Académica</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .company-card {
            transition: transform 0.2s, box-shadow 0.2s;
            border: 2px solid transparent;
        }
        .company-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            border-color: #0d6efd;
        }
        .company-icon {
            font-size: 2.5rem;
            color: #0d6efd;
        }
        .badge-roles {
            font-size: 0.7rem;
            position: absolute;
            top: 10px;
            right: 10px;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center min-vh-100 align-items-center">
            <div class="col-md-10">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h3 class="text-center mb-0">
                            <i class="fas fa-building me-2"></i>Seleccionar Centro educativo
                        </h3>
                    </div>
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <div class="avatar-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" 
                                 style="width: 60px; height: 60px; border-radius: 50%;">
                                <i class="fas fa-user fa-lg"></i>
                            </div>
                            <h5>Hola, <strong>{{ $user['name'] ?? 'Usuario' }}</strong></h5>
                            <p class="text-muted mb-0">Tienes acceso a {{ $companyCount }} centro(s) educativo(s)</p>
                        </div>
                        
                        @if(session('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @endif

                        <div class="row">
                            @foreach($companies as $company)
                            <div class="col-md-6 mb-4">
                                <div class="card h-100 company-card position-relative">
                                    <span class="badge bg-primary badge-roles">
                                        <i class="fas fa-user-tag me-1"></i>
                                        {{ count($company['roles'] ?? []) }} rol(es)
                                    </span>
                                    <div class="card-body text-center p-4">
                                        @if(!empty($company['logo']))
                                            <img src="{{ asset('storage/' . $company['logo']) }}" 
                                                 alt="{{ $company['name'] }}" 
                                                 class="rounded mb-3" style="width: 80px; height: 80px; object-fit: cover;">
                                        @else
                                            <div class="company-icon mb-3">
                                                <i class="fas fa-school"></i>
                                            </div>
                                        @endif
                                        
                                        <h5 class="card-title">{{ $company['name'] }}</h5>
                                        
                                        @if(!empty($company['description']))
                                            <p class="card-text text-muted small">
                                                {{ $company['description'] }}
                                            </p>
                                        @endif
                                        
                                        @if(!empty($company['roles']))
                                            <div class="mb-3">
                                                <small class="text-muted">Roles disponibles:</small>
                                                <div class="d-flex flex-wrap justify-content-center gap-1 mt-1">
                                                    @foreach($company['roles'] as $role)
                                                        <span class="badge bg-info">{{ $role }}</span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                        
                                        <form action="{{ route('company.switch') }}" method="POST" class="mt-3">
                                            @csrf
                                            <input type="hidden" name="company_id" value="{{ $company['id'] }}">
                                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                                <i class="fas fa-check-circle me-2"></i> Seleccionar este centro
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <div class="text-center mt-4 pt-3 border-top">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary">
                                    <i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesión
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>