<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Clase extends Model
{
    protected $table = 'clases';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'descripcion',
        'instructor',
        'dia_semana',
        'hora_inicio',
        'hora_fin',
        'cupo_maximo',
        'activa',
    ];

    protected $casts = [
        'id' => 'integer',
        'cupo_maximo' => 'integer',
        'activa' => 'boolean',
    ];
}
