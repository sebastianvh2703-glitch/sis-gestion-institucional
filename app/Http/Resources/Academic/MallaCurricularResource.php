<?php

declare(strict_types=1);

namespace App\Http\Resources\Academic;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MallaCurricularResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'anio_escolar_id' => $this->anio_escolar_id,
            'grado_id' => $this->grado_id,
            'area_id' => $this->area_id,
            'horas_semanales' => $this->horas_semanales,
            'peso_area' => $this->peso_area,
            'se_promedia' => $this->se_promedia,
            'grado' => $this->whenLoaded('grado', fn (): array => [
                'id' => $this->grado->id,
                'nombre' => $this->grado->nombre,
                'nivel' => $this->grado->nivel?->nombre,
                'nivel_id' => $this->grado->nivel_id,
            ]),
            'area' => $this->whenLoaded('area', fn (): array => ['id' => $this->area->id, 'nombre' => $this->area->nombre, 'abreviatura' => $this->area->abreviatura]),
            'asignaciones' => AsignacionDocenteResource::collection($this->whenLoaded('asignaciones')),
        ];
    }
}
