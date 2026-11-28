<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asistencia extends Model
{
    protected $table = 'asistencias';
    public $timestamps = false;

    protected $fillable = [
        'cliente_id',
        'membresia_id',
        'fecha_hora',
        'acceso_permitido',
        'observacion',
    ];

    protected $casts = [
        'id' => 'integer',
        'cliente_id' => 'integer',
        'membresia_id' => 'integer',
        'acceso_permitido' => 'boolean',
    ];
}
