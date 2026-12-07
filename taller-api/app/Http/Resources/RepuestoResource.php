<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RepuestoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'nombre'      => $this->nombre,
            'descripcion' => $this->descripcion ?? null,
            'stock'       => (int) $this->stock,
            'precio'      => (float) $this->precio,
            'creado_en'   => $this->created_at?->toISOString(),
        ];
    }
}