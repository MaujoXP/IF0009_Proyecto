<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    protected $table = 'pagos';
    public $timestamps = false;

    protected $fillable = [
        'membresia_id',
        'cliente_id',
        'registrado_por',
        'monto',
        'metodo_pago',
        'referencia',
        'fecha_pago',
        'estado',
        'notas',
    ];

    protected $casts = [
        'id' => 'integer',
        'membresia_id' => 'integer',
        'cliente_id' => 'integer',
        'registrado_por' => 'integer',
        'monto' => 'float',
    ];
}
