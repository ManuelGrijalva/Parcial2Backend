<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\Usuario;

class AuthController extends Controller
{
    /**
     * Registro de un nuevo usuario
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'nombre'   => 'required|string|max:150',
            'password' => 'required|string|min:6',
            
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $usuario = Usuario::create($validated);

        // Generar token con expiración (ejemplo: 1 hora)
        $tokenResult = $usuario->createToken('api-token', ['*'], now()->addHour());
        $token = $tokenResult->plainTextToken;

        return response()->json([
            'message' => 'Usuario registrado exitosamente',
            'usuario' => $usuario,
            'token'   => $token,
            'expires_at' => $tokenResult->accessToken->expires_at ?? null,
        ], 201);
    }

    /**
     * Login de usuario existente
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $usuario = Usuario::where('email', $request->email)->first();

        if (! $usuario || ! Hash::check($request->password, $usuario->password)) {
            // Registrar intento fallido en logs
            \Log::warning('Intento fallido de login', [
                'email' => $request->email,
                'ip' => $request->ip(),
                'fecha' => now()
            ]);
            throw ValidationException::withMessages([
                'email' => ['Credenciales inválidas.'],
            ]);
        }

        // Generar token con expiración (ejemplo: 1 hora)
        $tokenResult = $usuario->createToken('api-token', ['*'], now()->addHour());
        $token = $tokenResult->plainTextToken;

        return response()->json([
            'message' => 'Login exitoso',
            'usuario' => $usuario,
            'token'   => $token,
            'expires_at' => $tokenResult->accessToken->expires_at ?? null,
        ]);
    }

    /**
     * Formulario de login para testing desde navegador
     */
    public function loginForm()
    {
        return response()->json([
            'message' => 'Este endpoint requiere POST. Usa Postman o curl para hacer login.',
            'endpoint' => 'POST /api/login',
            'example' => [
                'email' => 'isaac@isaac.com',
                'password' => '123456'
            ]
        ]);
    }

    /**
     * Logout (revocar tokens)
     */
    /**
     * Logout seguro: revoca todos los tokens del usuario autenticado.
     * Si el usuario no está autenticado, responde 401 Unauthorized.
     */
    public function logout(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            // Si no hay usuario autenticado, responder 401
            return response()->json(['message' => 'No autenticado'], 401);
        }
        // Revocar todos los tokens del usuario
        $user->tokens()->delete();
        return response()->json([
            'message' => 'Logout exitoso, tokens revocados'
        ]);
    }
}
