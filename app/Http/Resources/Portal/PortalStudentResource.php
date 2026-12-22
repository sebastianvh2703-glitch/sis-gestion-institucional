<?php

declare(strict_types=1);

namespace App\Http\Resources\Portal;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PortalStudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $enrollment = $this->whenLoaded('matriculas', fn () => $this->matriculas->first());

        return [
            'id' => $this->id,
            'nombre' => trim($this->nombres.' '.$this->apellido_paterno.' '.$this->apellido_materno),
            'codigo' => $this->codigo_estudiante_siagie,
            'grado' => $enrollment?->seccion?->grado?->nombre,
            'seccion' => $enrollment?->seccion?->nombre,
            'nivel' => $enrollment?->seccion?->grado?->nivel?->nombre,
            'matricula_id' => $enrollment?->id,
        ];
    }
}
