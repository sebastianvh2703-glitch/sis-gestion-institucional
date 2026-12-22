<?php

declare(strict_types=1);

namespace App\Http\Resources\Evaluation;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nivel_id' => $this->nivel_id,
            'codigo' => $this->codigo,
            'etiqueta' => $this->etiqueta,
            'valor_numerico_min' => $this->valor_numerico_min,
            'valor_numerico_max' => $this->valor_numerico_max,
            'valor_equivalente' => $this->valor_equivalente,
            'es_aprobatorio' => $this->es_aprobatorio,
            'color_hex' => $this->color_hex,
        ];
    }
}
