<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ValidateOrigin
{
    /**
     * Maneja una petición entrante y valida el origen.
     * Permite solo solicitudes desde el frontend permitido.
     */
    public function handle(Request $request, Closure $next)
    {
        $allowedOrigins = [
            'http://localhost:5173', // Cambia esto por tu dominio en producción
        ];
        $origin = $request->headers->get('origin');
        if ($origin && !in_array($origin, $allowedOrigins)) {
            return response()->json(['message' => 'Origen no permitido'], 403);
        }
        return $next($request);
    }
}
