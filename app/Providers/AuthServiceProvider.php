<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use App\Services\AuthService;

class AuthServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(AuthService::class, function ($app) {
            return new AuthService($app->make(\App\Services\ApiService::class));
        });
    }

    public function boot()
    {
        // Compartir datos de autenticación con todas las vistas
        View::composer('*', function ($view) {
            $authService = app(AuthService::class);
            $view->with('auth', [
                'user' => $authService->getCurrentUser(),
                'currentInstitution' => $authService->getCurrentInstitution(),
                'permissions' => $authService->getPermissions(),
            ]);
        });
    }
}