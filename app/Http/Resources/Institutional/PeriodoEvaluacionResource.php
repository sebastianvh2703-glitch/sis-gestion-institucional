<?php

declare(strict_types=1);

namespace App\Http\Resources\Institutional;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeriodoEvaluacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'anio_escolar_id' => $this->anio_escolar_id,
            'tipo_periodo' => $this->tipo_periodo,
            'nombre' => $this->nombre,
            'numero_orden' => $this->numero_orden,
            'fecha_inicio' => $this->fecha_inicio?->toDateString(),
            'fecha_fin' => $this->fecha_fin?->toDateString(),
            'fecha_cierre_notas' => $this->fecha_cierre_notas?->toDateTimeString(),
            'estado' => $this->estado,
        ];
    }
}
