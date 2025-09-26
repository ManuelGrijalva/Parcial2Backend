<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ValidateOrigin
{
    /**
     * Maneja una petición entrante y valida el origen.
     * [TENANT] Actualizado para soportar múltiples subdominios en multitenancy
     */
    public function handle(Request $request, Closure $next)
    {
        $allowedOrigins = [
            'http://localhost:5173',
            'http://127.0.0.1:5173',
            // [AWS] Orígenes para producción
            'http://18.188.115.104:5173',
            'http://18.188.115.104',
            'https://18.188.115.104',
            // [TENANT] Patrones para subdominios
            'http://*.localhost:5173',
            'http://*.18.188.115.104',
            'https://*.18.188.115.104',
        ];
        
        $origin = $request->headers->get('origin');
        
        if ($origin && !$this->isOriginAllowed($origin, $allowedOrigins)) {
            return response()->json(['message' => 'Origen no permitido'], 403);
        }
        
        return $next($request);
    }
    
    /**
     * Verifica si el origen está permitido, incluyendo wildcards para subdominios
     */
    private function isOriginAllowed($origin, $allowedOrigins)
    {
        foreach ($allowedOrigins as $allowed) {
            // Verificación exacta
            if ($origin === $allowed) {
                return true;
            }
            
            // Verificación con wildcard para subdominios
            if (strpos($allowed, '*') !== false) {
                $pattern = str_replace('*', '([a-zA-Z0-9-]+)', $allowed);
                $pattern = '#^' . $pattern . '$#';
                if (preg_match($pattern, $origin)) {
                    return true;
                }
            }
        }
        
        return false;
    }
}
