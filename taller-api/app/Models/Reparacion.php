<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(Tecnico::class, 'tecnico_id');
    }
}