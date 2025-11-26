<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class ViewServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Compartir datos de autenticación con todas las vistas
        View::composer('*', function ($view) {
            try {
                // Verificar si el servicio existe
                if (!app()->bound(\App\Services\AuthService::class)) {
                    throw new \Exception('AuthService no está registrado');
                }
                
                $authService = app(\App\Services\AuthService::class);
                
                // Verificar que los métodos existan
                if (!method_exists($authService, 'getCurrentUser') || 
                    !method_exists($authService, 'getCurrentCompany') ||
                    !method_exists($authService, 'getPermissions') ||
                    !method_exists($authService, 'getCompanyIds')) {
                    throw new \Exception('Métodos faltantes en AuthService');
                }
                
                $view->with([
                    'authUser' => $authService->getCurrentUser(),
                    'authCompany' => $authService->getCurrentCompany(),
                    'authPermissions' => $authService->getPermissions(),
                    'authCompanyIds' => $authService->getCompanyIds(),
                ]);
                
            } catch (\Exception $e) {
                // Si hay algún error, establecer valores por defecto
                \Illuminate\Support\Facades\Log::error('Error en ViewServiceProvider: ' . $e->getMessage());
                
                $view->with([
                    'authUser' => null,
                    'authCompany' => null,
                    'authPermissions' => [],
                    'authCompanyIds' => [],
                ]);
            }
        });
    }
}