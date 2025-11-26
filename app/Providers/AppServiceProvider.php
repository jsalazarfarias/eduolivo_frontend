<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Registrar servicios
        $this->app->singleton(\App\Services\ApiService::class, function ($app) {
            return new \App\Services\ApiService();
        });

        $this->app->singleton(\App\Services\AuthService::class, function ($app) {
            return new \App\Services\AuthService($app->make(\App\Services\ApiService::class));
        });
    }

    public function boot(): void
    {
        // Compartir datos de autenticación con todas las vistas
        View::composer('*', function ($view) {
            $view->with([
                'authUser' => session('user'),
                'authCompany' => session('current_company'),
                'authPermissions' => session('permissions', []),
                'authCompanyIds' => session('company_ids', []),
            ]);
        });
    }
}