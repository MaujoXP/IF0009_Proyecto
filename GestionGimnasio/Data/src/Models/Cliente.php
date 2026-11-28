<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $table = 'clientes';
    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'cedula',
        'nombre_completo',
        'email',
        'telefono',
        'fecha_nacimiento',
        'codigo_qr',
        'fecha_registro',
        'activo',
    ];

    protected $casts = [
        'id' => 'integer',
        'usuario_id' => 'integer',
        'activo' => 'boolean',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function membresias()
    {
        return $this->hasMany(Membresia::class, 'cliente_id');
    }
}
