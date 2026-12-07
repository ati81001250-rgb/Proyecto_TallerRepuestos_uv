<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reparacion extends Model
{
    protected $table = 'reparaciones';

    protected $fillable = [
        'equipo_id',
        'tecnico_id',
        'problema',
        'diagnostico',
        'estado',
        'costo',
        'fecha_ingreso',
    ];
}