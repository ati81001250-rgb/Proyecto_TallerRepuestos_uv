<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TecnicoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'nombre'       => $this->nombre,
            'apellido'     => $this->apellido,
            'especialidad' => $this->especialidad,
            'telefono'     => $this->telefono,
            'correo'       => $this->correo,
            'rol'          => $this->rol,
            'es_activo'    => (bool) $this->es_activo,
            'creado_en'    => $this->created_at?->toISOString(),
        ];
    }
}