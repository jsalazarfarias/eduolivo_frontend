<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\Authenticate;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\CourseController;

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