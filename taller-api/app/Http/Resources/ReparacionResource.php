<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReparacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'equipo_id'          => $this->equipo_id,
            'tecnico_id'         => $this->tecnico_id,
            'diagnostico'        => $this->diagnostico,
            'estado'             => $this->estado,
            'costo_total'        => (float) ($this->costo_total ?? 0),
            'fecha_ingreso'      => $this->fecha_ingreso ?? $this->created_at?->toDateString(),
            'fecha_entrega'      => $this->fecha_entrega ?? null,
            'equipo'             => new EquipoResource($this->whenLoaded('equipo')),
            'tecnico'            => new TecnicoResource($this->whenLoaded('tecnico')),
            'repuestos'          => RepuestoResource::collection($this->whenLoaded('repuestos')),
        ];
    }
}