<?php

declare(strict_types=1);

namespace App\Http\Resources\Academic;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AsignacionDocenteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'seccion_id' => $this->seccion_id,
            'malla_curricular_id' => $this->malla_curricular_id,
            'docente_id' => $this->docente_id,
            'es_titular' => $this->es_titular,
            'fecha_inicio' => $this->fecha_inicio?->toDateString(),
            'fecha_fin' => $this->fecha_fin?->toDateString(),
            'seccion' => $this->whenLoaded('seccion', fn (): array => [
                'id' => $this->seccion->id,
                'nombre' => $this->seccion->nombre,
                'grado_id' => $this->seccion->grado_id,
            ]),
            'malla' => $this->whenLoaded('malla', fn (): array => [
                'id' => $this->malla->id,
                'area' => $this->malla->area?->nombre,
                'grado' => $this->malla->grado?->nombre,
                'grado_id' => $this->malla->grado_id,
                'nivel_id' => $this->malla->grado?->nivel_id,
            ]),
            'docente' => $this->whenLoaded('docente', fn (): array => [
                'id' => $this->docente->id,
                'nombre' => $this->docente->user?->name,
                'cargo' => $this->docente->cargo,
            ]),
        ];
    }
}
