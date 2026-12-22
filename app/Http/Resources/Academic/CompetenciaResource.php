<?php

declare(strict_types=1);

namespace App\Http\Resources\Academic;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompetenciaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'area_id' => $this->area_id,
            'codigo_siagie' => $this->codigo_siagie,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'orden' => $this->orden,
            'activo' => $this->activo,
            'area' => $this->whenLoaded('area', fn (): array => ['id' => $this->area->id, 'nombre' => $this->area->nombre]),
        ];
    }
}
