<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $table = 'roles';
    public $timestamps = false;

    protected $fillable = ['nombre', 'descripcion'];

    protected $casts = [
        'id' => 'integer',
    ];
}
