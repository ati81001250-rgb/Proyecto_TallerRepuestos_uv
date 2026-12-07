<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Repuestos extends Model
{
    protected $table = 'repuestos';
    protected $primaryKey = 'id';

    protected $fillable = [
        'nombre',
        'descripcion',
        'stock',
        'precio'
    ];

    protected $casts = [
        'stock' => 'integer',
        'precio' => 'decimal:2',
    ];
}