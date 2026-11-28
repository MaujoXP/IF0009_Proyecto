<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanMembresia extends Model
{
    protected $table = 'planes_membresia';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'descripcion',
        'duracion_dias',
        'precio',
        'activo',
    ];

    protected $casts = [
        'id' => 'integer',
        'duracion_dias' => 'integer',
        'precio' => 'float',
        'activo' => 'boolean',
    ];
}
