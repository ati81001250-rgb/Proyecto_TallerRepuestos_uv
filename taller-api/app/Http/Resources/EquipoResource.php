<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'tipo'         => $this->tipo,
            'marca'        => $this->marca,
            'modelo'       => $this->modelo,
            'numero_serie' => $this->numero_serie,
            'cliente_id'   => $this->cliente_id,
            'cliente'      => new ClienteResource($this->whenLoaded('cliente')),
            'creado_en'    => $this->created_at?->toISOString(),
        ];
    }
}