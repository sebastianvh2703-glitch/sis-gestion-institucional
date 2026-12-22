<?php

declare(strict_types=1);

namespace App\Http\Resources\Academic;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NivelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sede_id' => $this->sede_id,
            'codigo_modular' => $this->codigo_modular,
            'nombre' => $this->nombre,
            'tipo_calificacion' => $this->tipo_calificacion,
            'activo' => $this->activo,
            'grados' => GradoResource::collection($this->whenLoaded('grados')),
            'areas' => AreaResource::collection($this->whenLoaded('areas')),
        ];
    }
}
