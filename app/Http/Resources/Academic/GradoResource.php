<?php

declare(strict_types=1);

namespace App\Http\Resources\Academic;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nivel_id' => $this->nivel_id,
            'codigo_siagie' => $this->codigo_siagie,
            'nombre' => $this->nombre,
            'orden' => $this->orden,
            'edad_normativa' => $this->edad_normativa,
            'nivel' => $this->whenLoaded('nivel', fn (): array => ['id' => $this->nivel->id, 'nombre' => $this->nivel->nombre]),
        ];
    }
}
