<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\ApiService;
use Illuminate\Http\Request;

class StudentController extends Controller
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
        
        // Aquí llamarías a la API para obtener estudiantes
        $response = $this->apiService->get('/students', [
            'company_id' => $currentCompany
        ]);

        $students = $response['data'] ?? [];
        
        return view('students.index', compact('students'));
    }

    public function create()
    {
        return view('students.create');
    }

    public function store(Request $request)
    {
        // Lógica para crear estudiante
    }

    public function show($id)
    {
        // Lógica para mostrar estudiante
    }

    public function edit($id)
    {
        // Lógica para editar estudiante
    }

    public function update(Request $request, $id)
    {
        // Lógica para actualizar estudiante
    }

    public function destroy($id)
    {
        // Lógica para eliminar estudiante
    }
}