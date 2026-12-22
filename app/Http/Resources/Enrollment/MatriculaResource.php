<?php

declare(strict_types=1);

namespace App\Http\Resources\Enrollment;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatriculaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo_matricula' => $this->codigo_matricula,
            'anio_escolar_id' => $this->anio_escolar_id,
            'estudiante_id' => $this->estudiante_id,
            'seccion_id' => $this->seccion_id,
            'fecha_matricula' => $this->fecha_matricula?->toDateString(),
            'tipo_matricula' => $this->tipo_matricula,
            'condicion' => $this->condicion,
            'estado' => $this->estado,
            'observaciones' => $this->observaciones,
            'estudiante' => $this->whenLoaded('estudiante', fn (): array => [
                'id' => $this->estudiante->id,
                'codigo_estudiante_siagie' => $this->estudiante->codigo_estudiante_siagie,
                'tipo_documento' => $this->estudiante->tipo_documento,
                'numero_documento' => $this->estudiante->numero_documento,
                'nombre' => trim($this->estudiante->nombres.' '.$this->estudiante->apellido_paterno.' '.$this->estudiante->apellido_materno),
            ]),
            'seccion' => $this->whenLoaded('seccion', fn (): array => [
                'id' => $this->seccion->id,
                'nombre' => $this->seccion->nombre,
                'grado_id' => $this->seccion->grado_id,
                'grado' => $this->seccion->grado?->nombre,
                'nivel_id' => $this->seccion->grado?->nivel_id,
                'nivel' => $this->seccion->grado?->nivel?->nombre,
                'aforo_maximo' => $this->seccion->aforo_maximo,
                'ocupadas' => $this->seccion->matriculas_ocupadas_count ?? null,
            ]),
            'movimientos' => MovimientoMatriculaResource::collection($this->whenLoaded('movimientos')),
        ];
    }
}
