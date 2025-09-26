<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class MultiTenancyMiddleware
{
    /**
     * Handle an incoming request.
     * 
     * Este middleware detecta el subdominio y configura automáticamente
     * la conexión a la base de datos del tenant correspondiente.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Obtener el host de la request
        $host = $request->getHost();
        
        // Extraer el subdominio
        $subdomain = $this->extractSubdomain($host);
        
        if ($subdomain && $subdomain !== 'www') {
            // Configurar conexión de base de datos para el tenant
            $this->configureTenantDatabase($subdomain);
            
            // Agregar el tenant al request para uso posterior
            $request->merge(['tenant' => $subdomain]);
        }
        
        return $next($request);
    }
    
    /**
     * Extrae el subdominio del host
     * 
     * @param string $host
     * @return string|null
     */
    private function extractSubdomain($host)
    {
        // Para desarrollo local (ej: empresa1.localhost)
        if (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false) {
            $parts = explode('.', $host);
            return count($parts) > 1 ? $parts[0] : null;
        }
        
        // Para producción (ej: empresa1.midominio.com)
        $parts = explode('.', $host);
        if (count($parts) >= 3) {
            return $parts[0];
        }
        
        return null;
    }
    
    /**
     * Configura la conexión de base de datos para el tenant
     * 
     * @param string $tenant
     */
    private function configureTenantDatabase($tenant)
    {
        // Sanitizar el nombre del tenant para seguridad
        $tenant = preg_replace('/[^a-zA-Z0-9_]/', '', $tenant);
        
        // Configurar nueva conexión de base de datos
        $databaseName = 'tenant_' . $tenant;
        
        Config::set('database.connections.tenant', [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => $databaseName,
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
        ]);
        
        // Cambiar la conexión por defecto
        Config::set('database.default', 'tenant');
        
        // Purgar las conexiones existentes para forzar nueva conexión
        DB::purge('tenant');
    }
}