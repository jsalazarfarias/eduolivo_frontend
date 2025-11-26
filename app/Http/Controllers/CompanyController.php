<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CompanyController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function select()
    {
        Log::info('=== ACCEDIENDO A COMPANY.SELECT ===');
        
        $companyIds = $this->authService->getCompanyIds();
        
        Log::info('Company IDs en sesión: ', $companyIds);
        Log::info('Usuario en sesión: ', [$this->authService->getCurrentUser()]);
        
        if (count($companyIds) === 1) {
            Log::info('Auto-seleccionando compañía única');
            $this->authService->setCurrentCompany($companyIds[0]);
            return redirect()->route('dashboard');
        }

        if (count($companyIds) === 0) {
            Log::error('Usuario sin compañías asignadas');
            return redirect()->route('login')->with('error', 'No tiene compañías asignadas');
        }

        // Crear array de compañías para la vista
        $companies = [];
        foreach ($companyIds as $companyId) {
            $companies[] = [
                'id' => $companyId,
                'name' => 'Compañía ' . substr($companyId, 0, 8)
            ];
        }

        Log::info('Mostrando selección de ' . count($companies) . ' compañías');
        
        return view('company.select', compact('companies'));
    }

    public function switch(Request $request)
    {
        Log::info('Cambiando compañía');
        
        $request->validate([
            'company_id' => 'required|string'
        ]);

        $result = $this->authService->switchCompany($request->company_id);

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        return redirect()->route('dashboard')->with('success', 'Compañía cambiada exitosamente');
    }
}