<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable; // Para login con Auth
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'usuarios'; // Nombre exacto de la tabla

    protected $fillable = [
        'nombre',
        'email',
        'password',
        'rol',
    ];

    // Ocultar campos sensibles al devolver el modelo en JSON
    protected $hidden = [
        'password',
    ];

    /**
     * [TENANT] Obtener la conexión de base de datos para el modelo
     * Asegura que siempre use la conexión del tenant activo
     */
    public function getConnectionName()
    {
        return config('database.default');
    }

    // Relación con Tareas
    public function tareas()
    {
        return $this->hasMany(Tarea::class, 'user_id');
    }
}
