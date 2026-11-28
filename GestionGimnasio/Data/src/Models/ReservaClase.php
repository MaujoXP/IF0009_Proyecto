<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservaClase extends Model
{
    protected $table = 'reservas_clases';
    public $timestamps = false;

    protected $fillable = [
        'clase_id',
        'cliente_id',
        'fecha_clase',
        'estado',
    ];

    protected $casts = [
        'id' => 'integer',
        'clase_id' => 'integer',
        'cliente_id' => 'integer',
    ];
}
