<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\ApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CourseController extends Controller
{
    protected $authService;
    protected $apiService;

    public function __construct(AuthService $authService, ApiService $apiService)
    {
        $this->authService = $authService;
        $this->apiService = $apiService;
    }

    public function index()
    {
        $currentCompany = $this->authService->getCurrentCompany();
        $user = $this->authService->getCurrentUser();
        $permissions = $this->authService->getPermissions();

        Log::info('Accediendo a lista de cursos', [
            'company' => $currentCompany,
            'user' => $user['email']
        ]);

        // Verificar permiso
        if (!$this->authService->hasPermission('List courses')) {
            abort(403, 'No tiene permisos para ver la lista de cursos');
        }

        // Llamar a la API para obtener cursos
        $response = $this->apiService->get('/courses', [
            'company_id' => $currentCompany
        ]);

        $courses = $response['data'] ?? [];
        $error = isset($response['error']) ? $response['error'] : null;

        return view('courses.index', compact('courses', 'error'));
    }

    public function create()
    {
        if (!$this->authService->hasPermission('Create courses')) {
            abort(403, 'No tiene permisos para crear cursos');
        }

        return view('courses.create');
    }

    public function store(Request $request)
    {
        if (!$this->authService->hasPermission('Create courses')) {
            abort(403, 'No tiene permisos para crear cursos');
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50',
            'description' => 'nullable|string',
            'credits' => 'nullable|integer',
            'hours' => 'nullable|integer',
        ]);

        $currentCompany = $this->authService->getCurrentCompany();
        $data['company_id'] = $currentCompany;

        $response = $this->apiService->post('/courses', $data);

        if (isset($response['error'])) {
            return back()->with('error', $response['error'])->withInput();
        }

        return redirect()->route('courses.index')->with('success', 'Curso creado exitosamente');
    }

    public function show($id)
    {
        if (!$this->authService->hasPermission('List courses')) {
            abort(403, 'No tiene permisos para ver cursos');
        }

        $response = $this->apiService->get("/courses/{$id}");

        if (isset($response['error'])) {
            return redirect()->route('courses.index')->with('error', $response['error']);
        }

        $course = $response['data'] ?? [];

        return view('courses.show', compact('course'));
    }

    public function edit($id)
    {
        if (!$this->authService->hasPermission('Update courses')) {
            abort(403, 'No tiene permisos para editar cursos');
        }

        $response = $this->apiService->get("/courses/{$id}");

        if (isset($response['error'])) {
            return redirect()->route('courses.index')->with('error', $response['error']);
        }

        $course = $response['data'] ?? [];

        return view('courses.edit', compact('course'));
    }

    public function update(Request $request, $id)
    {
        if (!$this->authService->hasPermission('Update courses')) {
            abort(403, 'No tiene permisos para editar cursos');
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50',
            'description' => 'nullable|string',
            'credits' => 'nullable|integer',
            'hours' => 'nullable|integer',
        ]);

        $response = $this->apiService->put("/courses/{$id}", $data);

        if (isset($response['error'])) {
            return back()->with('error', $response['error'])->withInput();
        }

        return redirect()->route('courses.index')->with('success', 'Curso actualizado exitosamente');
    }

    public function destroy($id)
    {
        if (!$this->authService->hasPermission('Delete courses')) {
            abort(403, 'No tiene permisos para eliminar cursos');
        }

        $response = $this->apiService->delete("/courses/{$id}");

        if (isset($response['error'])) {
            return redirect()->route('courses.index')->with('error', $response['error']);
        }

        return redirect()->route('courses.index')->with('success', 'Curso eliminado exitosamente');
    }

    public function search(Request $request)
    {
        if (!$this->authService->hasPermission('Search courses')) {
            abort(403, 'No tiene permisos para buscar cursos');
        }

        $currentCompany = $this->authService->getCurrentCompany();
        
        $response = $this->apiService->get('/courses', [
            'company_id' => $currentCompany,
            'search' => $request->get('search'),
            'page' => $request->get('page', 1)
        ]);

        $courses = $response['data'] ?? [];
        $error = isset($response['error']) ? $response['error'] : null;

        return view('courses.index', compact('courses', 'error'));
    }
}