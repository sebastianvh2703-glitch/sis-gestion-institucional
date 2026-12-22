<?php

declare(strict_types=1);

namespace App\Http\Resources\Institutional;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnioEscolarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'anio' => $this->anio,
            'nombre' => $this->nombre,
            'fecha_inicio' => $this->fecha_inicio?->toDateString(),
            'fecha_fin' => $this->fecha_fin?->toDateString(),
            'estado' => $this->estado,
            'permitir_notas_extemporaneas' => $this->permitir_notas_extemporaneas,
            'periodos_count' => $this->whenCounted('periodos'),
        ];
    }
}
