<?php

declare(strict_types=1);

namespace App\Http\Resources\Academic;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeccionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'anio_escolar_id' => $this->anio_escolar_id,
            'grado_id' => $this->grado_id,
            'tutor_id' => $this->tutor_id,
            'nombre' => $this->nombre,
            'aforo_maximo' => $this->aforo_maximo,
            'turno' => $this->turno,
            'aula_fisica' => $this->aula_fisica,
            'google_classroom_id' => $this->google_classroom_id,
            'activo' => $this->activo,
            'grado' => $this->whenLoaded('grado', fn (): array => [
                'id' => $this->grado->id,
                'nombre' => $this->grado->nombre,
                'nivel' => $this->grado->nivel?->nombre,
                'nivel_id' => $this->grado->nivel_id,
            ]),
            'tutor' => $this->whenLoaded('tutor', fn (): ?array => $this->tutor ? [
                'id' => $this->tutor->id,
                'nombre' => $this->tutor->user?->name,
                'cargo' => $this->tutor->cargo,
            ] : null),
            'asignaciones_count' => $this->whenCounted('asignaciones'),
        ];
    }
}
