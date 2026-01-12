<?php
use Illuminate\Http\Request; // <-- ESTA LÍNEA ES CRÍTICA
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\Authenticate;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\AcademicReportController;
use App\Http\Controllers\StudentMatrixReportController;
use App\Http\Controllers\StudentMatrixLetterReportController;


// ===== RUTAS PÚBLICAS =====
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Ruta de verificación
Route::get('/check-session', function () {
    return [
        'session_has_user' => session()->has('user') ? 'YES' : 'NO',
        'user_email' => session('user.email', 'NO USER'),
        'company_ids' => session('company_ids', [])
    ];
});

Route::get('/', function () {
    // Si ya está autenticado, redirigir según tenga compañía
    if (session()->has('user')) {
        if (session()->has('current_company')) {
            return redirect()->route('dashboard');
        } else {
            return redirect()->route('company.select');
        }
    }
    
    return redirect()->route('login');
});

// ===== RUTAS PROTEGIDAS =====

// Selección de compañía
Route::get('/company/select', [CompanyController::class, 'select'])
    ->middleware(Authenticate::class)
    ->name('company.select');

Route::post('/company/switch', [CompanyController::class, 'switch'])
    ->middleware(Authenticate::class)
    ->name('company.switch');

// Dashboard (requiere compañía seleccionada)
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware([Authenticate::class, 'company'])
    ->name('dashboard');

// Estudiantes
Route::prefix('students')->middleware([Authenticate::class, 'company'])->group(function () {
    Route::get('/', [StudentController::class, 'index'])->name('students.index');
    Route::get('/create', [StudentController::class, 'create'])->name('students.create');
    Route::post('/', [StudentController::class, 'store'])->name('students.store');
    Route::get('/{id}', [StudentController::class, 'show'])->name('students.show');
    Route::get('/{id}/edit', [StudentController::class, 'edit'])->name('students.edit');
    Route::put('/{id}', [StudentController::class, 'update'])->name('students.update');
    Route::delete('/{id}', [StudentController::class, 'destroy'])->name('students.destroy');
});

// Docentes
Route::prefix('teachers')->middleware([Authenticate::class, 'company'])->group(function () {
    Route::get('/', [TeacherController::class, 'index'])->name('teachers.index');
    Route::get('/create', [TeacherController::class, 'create'])->name('teachers.create');
    Route::post('/', [TeacherController::class, 'store'])->name('teachers.store');
    Route::get('/{id}', [TeacherController::class, 'show'])->name('teachers.show');
    Route::get('/{id}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
    Route::put('/{id}', [TeacherController::class, 'update'])->name('teachers.update');
    Route::delete('/{id}', [TeacherController::class, 'destroy'])->name('teachers.destroy');
});

// Cursos
Route::prefix('courses')->middleware([Authenticate::class, 'company'])->group(function () {
    Route::get('/', [CourseController::class, 'index'])->name('courses.index');
    Route::get('/create', [CourseController::class, 'create'])->name('courses.create');
    Route::post('/', [CourseController::class, 'store'])->name('courses.store');
    Route::get('/{id}', [CourseController::class, 'show'])->name('courses.show');
    Route::get('/{id}/edit', [CourseController::class, 'edit'])->name('courses.edit');
    Route::put('/{id}', [CourseController::class, 'update'])->name('courses.update');
    Route::delete('/{id}', [CourseController::class, 'destroy'])->name('courses.destroy');
});

Route::prefix('reports')->name('reports.')->group(function () {
        // Página de inicio de reportes (formulario)
        Route::get('/', [AcademicReportController::class, 'index'])->name('index');
        
        // Generar reporte (POST)
        Route::post('/generate', [AcademicReportController::class, 'generate'])->name('generate');
        
        // Ver reporte (GET con parámetros)
        Route::get('/show', [AcademicReportController::class, 'show'])->name('show');
        
        // Descargar reporte
        Route::get('/download/{format}', [AcademicReportController::class, 'download'])->name('download');
        
        // API JSON
        Route::get('/api/json', [AcademicReportController::class, 'getJson'])->name('api.json');
    });

    // Rutas para reportes matriciales
Route::prefix('matrix-reports')->name('reports.matrix.')->group(function () {
    Route::get('/', [StudentMatrixReportController::class, 'index'])->name('index');
    Route::post('/generate', [StudentMatrixReportController::class, 'generate'])->name('generate');
    Route::post('/period', [StudentMatrixReportController::class, 'generatePeriodReport'])->name('period');
    Route::get('/export/excel', [StudentMatrixReportController::class, 'exportExcel'])->name('export.excel');
});

// Rutas para reportes matriciales en letras
 // Ruta para obtener años académicos (DEBE estar dentro del mismo middleware group)
    // Ruta /api/academic-years - Versión CORREGIDA (SIN EMOJIS)
Route::get('/api/academic-years', function (Request $request) {
    
    // Log de inicio (SIN EMOJIS)
    \Log::info('INICIO /api/academic-years', [
        'company_id' => $request->query('company_id'),
        'ip' => $request->ip(),
        'user_agent' => $request->header('User-Agent')
    ]);
    
    try {
        // 1. Validar company_id
        $companyId = $request->query('company_id');
        
        if (!$companyId) {
            \Log::warning('company_id no proporcionado');
            return response()->json([
                'status' => 400,
                'message' => 'El parámetro company_id es requerido'
            ], 400);
        }
        
        \Log::info('Company ID recibido:', ['company_id' => $companyId]);
        
        // 2. Obtener token de sesión
        $token = Session::get('access_token');
        
        if (!$token) {
            \Log::error('NO hay token en la sesión');
            return response()->json([
                'status' => 401,
                'message' => 'No autenticado. Por favor inicie sesión.'
            ], 401);
        }
        
        \Log::info('Token encontrado, longitud:', ['length' => strlen($token)]);
        
        // 3. Obtener URL de API externa
        $apiBaseUrl = env('API_BASE_URL', 'http://127.0.0.1:8001/api/v1');
        $apiUrl = $apiBaseUrl . '/academic_years';
        
        \Log::info('Conectando a API externa:', [
            'api_url' => $apiUrl,
            'full_url' => $apiUrl . '?company_id=' . urlencode($companyId)
        ]);
        
        // 4. Hacer petición a API externa
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->timeout(30)->get($apiUrl, [
            'company_id' => $companyId
        ]);
        
        \Log::info('Respuesta de API externa:', [
            'status' => $response->status(),
            'content_type' => $response->header('Content-Type'),
            'body_length' => strlen($response->body())
        ]);
        
        // 5. Devolver respuesta
        $responseData = $response->json();
        
        \Log::info('Respuesta procesada, estructura:', [
            'has_status' => isset($responseData['status']),
            'has_data' => isset($responseData['data']),
            'has_message' => isset($responseData['message'])
        ]);
        
        return response()->json($responseData, $response->status());
        
    } catch (\Illuminate\Http\Client\ConnectionException $e) {
        \Log::error('ERROR DE CONEXION:', [
            'message' => $e->getMessage(),
            'api_url' => $apiUrl ?? 'No definida'
        ]);
        
        return response()->json([
            'status' => 503,
            'message' => 'No se pudo conectar con el servidor de la API',
            'error' => $e->getMessage(),
            'suggestion' => 'Verifica que la API externa esté corriendo en ' . env('API_BASE_URL')
        ], 503);
        
    } catch (\Illuminate\Http\Client\RequestException $e) {
        \Log::error('ERROR EN PETICION HTTP:', [
            'message' => $e->getMessage(),
            'response' => $e->response ? $e->response->body() : 'Sin respuesta'
        ]);
        
        return response()->json([
            'status' => 500,
            'message' => 'Error en la comunicación con la API externa',
            'error' => $e->getMessage()
        ], 500);
        
    } catch (\Exception $e) {
        \Log::error('ERROR INESPERADO:', [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
        
        return response()->json([
            'status' => 500,
            'message' => 'Error interno del servidor',
            'error' => $e->getMessage(),
            'exception' => get_class($e)
        ], 500);
    }
    
});
    
    // Rutas para reportes matriciales en letras
    Route::prefix('matrix-letter-reports')->name('reports.matrix-letter.')->group(function () {
        Route::get('/', [StudentMatrixLetterReportController::class, 'showForm'])->name('index');
        Route::post('/generate', [StudentMatrixLetterReportController::class, 'generateReport'])->name('generate');
    });

// ===== RUTAS DE ADMINISTRACIÓN =====
Route::prefix('administration')->middleware([Authenticate::class, 'company'])->group(function () {
    
    // Dashboard
    Route::get('/dashboard', [AdministrationController::class, 'dashboard'])->name('administration.dashboard');
    
    // Usuarios
    Route::prefix('users')->group(function () {
        Route::get('/', [AdministrationController::class, 'usersIndex'])->name('administration.users.index');
        Route::get('/create', [AdministrationController::class, 'usersCreate'])->name('administration.users.create');
        Route::post('/', [AdministrationController::class, 'usersStore'])->name('administration.users.store');
        Route::get('/{id}/edit', [AdministrationController::class, 'usersEdit'])->name('administration.users.edit');
        Route::put('/{id}', [AdministrationController::class, 'usersUpdate'])->name('administration.users.update');
        Route::delete('/{id}', [AdministrationController::class, 'usersDestroy'])->name('administration.users.destroy');
    });
    
    // Roles
    Route::prefix('roles')->group(function () {
        Route::get('/', [AdministrationController::class, 'rolesIndex'])->name('administration.roles.index');
        Route::get('/create', [AdministrationController::class, 'rolesCreate'])->name('administration.roles.create');
        Route::post('/', [AdministrationController::class, 'rolesStore'])->name('administration.roles.store');
        Route::get('/{id}/edit', [AdministrationController::class, 'rolesEdit'])->name('administration.roles.edit');
        Route::put('/{id}', [AdministrationController::class, 'rolesUpdate'])->name('administration.roles.update');
    });
    
    // Permisos
    Route::prefix('permissions')->group(function () {
        Route::get('/', [AdministrationController::class, 'permissionsIndex'])->name('administration.permissions.index');
        Route::get('/create', [AdministrationController::class, 'permissionsCreate'])->name('administration.permissions.create');
        Route::post('/', [AdministrationController::class, 'permissionsStore'])->name('administration.permissions.store');
        Route::get('/{id}/edit', [AdministrationController::class, 'permissionsEdit'])->name('administration.permissions.edit');
        Route::put('/{id}', [AdministrationController::class, 'permissionsUpdate'])->name('administration.permissions.update');
    });
    
    // Usuarios de Compañía
    Route::prefix('company-users')->group(function () {
        Route::get('/', [AdministrationController::class, 'companyUsersIndex'])->name('administration.company_users.index');
    });
});
Route::get('/debug-users-structure', function () {
    $apiService = app(\App\Services\ApiService::class);
    $response = $apiService->get('/users', ['pageSize' => 2]);
    
    echo "<pre>";
    print_r($response);
    echo "</pre>";
    
    return "Check the console for the full structure";
});

// En routes/web.php
Route::post('/change-role', [App\Http\Controllers\DashboardController::class, 'changeRole'])->name('role.change');
Route::get('/company/switch/{companyId}', [DashboardController::class, 'switchCompany'])->name('company.switch');
// Rutas de compañía
Route::get('/company/select', [CompanyController::class, 'select'])->name('company.select');
Route::post('/company/switch', [CompanyController::class, 'switch'])->name('company.switch');

// Dashboard (debe ir después de las rutas de compañía)
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
// Rutas para cambiar compañía desde el dashboard
Route::get('/company/switch-from-dashboard/{companyId}', [DashboardController::class, 'switchCompanyFromDashboard'])->name('company.switch.from.dashboard');