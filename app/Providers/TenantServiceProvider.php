<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class TenantServiceProvider extends ServiceProvider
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
     * 
     * [TENANT] Configuraciones globales para multitenancy
     */
    public function boot(): void
    {
        // Establecer longitud por defecto para claves de string
        Schema::defaultStringLength(191);
    }
}