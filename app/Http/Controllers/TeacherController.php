<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\ApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TeacherController extends Controller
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

        Log::info('Accediendo a lista de docentes', [
            'company' => $currentCompany,
            'user' => $user['email']
        ]);

        // Verificar permiso
        if (!$this->authService->hasPermission('List instructors')) {
            abort(403, 'No tiene permisos para ver la lista de docentes');
        }

        // Llamar a la API para obtener docentes
        $response = $this->apiService->get('/teachers', [
            'company_id' => $currentCompany
        ]);

        $teachers = $response['data'] ?? [];
        $error = isset($response['error']) ? $response['error'] : null;

        return view('teachers.index', compact('teachers', 'error'));
    }

    public function create()
    {
        if (!$this->authService->hasPermission('Create instructors')) {
            abort(403, 'No tiene permisos para crear docentes');
        }

        return view('teachers.create');
    }

    public function store(Request $request)
    {
        if (!$this->authService->hasPermission('Create instructors')) {
            abort(403, 'No tiene permisos para crear docentes');
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'nullable|string',
            'specialty' => 'nullable|string',
        ]);

        $currentCompany = $this->authService->getCurrentCompany();
        $data['company_id'] = $currentCompany;

        $response = $this->apiService->post('/teachers', $data);

        if (isset($response['error'])) {
            return back()->with('error', $response['error'])->withInput();
        }

        return redirect()->route('teachers.index')->with('success', 'Docente creado exitosamente');
    }

    public function show($id)
    {
        if (!$this->authService->hasPermission('List instructors')) {
            abort(403, 'No tiene permisos para ver docentes');
        }

        $response = $this->apiService->get("/teachers/{$id}");

        if (isset($response['error'])) {
            return redirect()->route('teachers.index')->with('error', $response['error']);
        }

        $teacher = $response['data'] ?? [];

        return view('teachers.show', compact('teacher'));
    }

    public function edit($id)
    {
        if (!$this->authService->hasPermission('Update instructors')) {
            abort(403, 'No tiene permisos para editar docentes');
        }

        $response = $this->apiService->get("/teachers/{$id}");

        if (isset($response['error'])) {
            return redirect()->route('teachers.index')->with('error', $response['error']);
        }

        $teacher = $response['data'] ?? [];

        return view('teachers.edit', compact('teacher'));
    }

    public function update(Request $request, $id)
    {
        if (!$this->authService->hasPermission('Update instructors')) {
            abort(403, 'No tiene permisos para editar docentes');
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'nullable|string',
            'specialty' => 'nullable|string',
        ]);

        $response = $this->apiService->put("/teachers/{$id}", $data);

        if (isset($response['error'])) {
            return back()->with('error', $response['error'])->withInput();
        }

        return redirect()->route('teachers.index')->with('success', 'Docente actualizado exitosamente');
    }

    public function destroy($id)
    {
        if (!$this->authService->hasPermission('Delete instructors')) {
            abort(403, 'No tiene permisos para eliminar docentes');
        }

        $response = $this->apiService->delete("/teachers/{$id}");

        if (isset($response['error'])) {
            return redirect()->route('teachers.index')->with('error', $response['error']);
        }

        return redirect()->route('teachers.index')->with('success', 'Docente eliminado exitosamente');
    }

    public function search(Request $request)
    {
        if (!$this->authService->hasPermission('Search instructors')) {
            abort(403, 'No tiene permisos para buscar docentes');
        }

        $currentCompany = $this->authService->getCurrentCompany();
        
        $response = $this->apiService->get('/teachers', [
            'company_id' => $currentCompany,
            'search' => $request->get('search'),
            'page' => $request->get('page', 1)
        ]);

        $teachers = $response['data'] ?? [];
        $error = isset($response['error']) ? $response['error'] : null;

        return view('teachers.index', compact('teachers', 'error'));
    }
}