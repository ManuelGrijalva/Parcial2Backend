<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tarea extends Model
{
    use HasFactory;

    protected $fillable = [
        'titulo',
        'descripcion',
        'estado',
        'fecha_vencimiento',
        'user_id'
    ];

    protected $casts = [
        'fecha_vencimiento' => 'date',
    ];

    /**
     * [TENANT] Obtener la conexión de base de datos para el modelo
     * Asegura que siempre use la conexión del tenant activo
     */
    public function getConnectionName()
    {
        return config('database.default');
    }

    // Relación con Usuario
    public function user()
    {
        return $this->belongsTo(Usuario::class, 'user_id');
    }
}
