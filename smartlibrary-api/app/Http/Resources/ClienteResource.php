<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClienteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'nombre'    => $this->nombre,
            'apellido'  => $this->apellido,
            'dni'       => $this->dni ?? null,
            'telefono'  => $this->telefono,
            'correo'    => $this->correo,
            'direccion' => $this->direccion ?? null,
            'equipos'   => EquipoResource::collection($this->whenLoaded('equipos')),
            'creado_en' => $this->created_at?->toISOString(),
        ];
    }
}