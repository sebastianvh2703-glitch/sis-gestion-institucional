<?php

declare(strict_types=1);

namespace App\Http\Resources\Enrollment;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EstudianteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo_estudiante_siagie' => $this->codigo_estudiante_siagie,
            'tipo_documento' => $this->tipo_documento,
            'numero_documento' => $this->numero_documento,
            'nombres' => $this->nombres,
            'apellido_paterno' => $this->apellido_paterno,
            'apellido_materno' => $this->apellido_materno,
            'nombre_completo' => trim($this->nombres.' '.$this->apellido_paterno.' '.$this->apellido_materno),
            'fecha_nacimiento' => $this->fecha_nacimiento?->toDateString(),
            'sexo' => $this->sexo,
            'foto_path' => $this->foto_path,
            'lengua_materna' => $this->lengua_materna,
            'religion' => $this->religion,
            'tiene_discapacidad' => $this->tiene_discapacidad,
            'detalle_nee' => $this->detalle_nee,
            'ficha_medica_json' => $this->ficha_medica_json ?? [],
            'estado_general' => $this->estado_general,
            'apoderados' => $this->whenLoaded('apoderados', fn (): array => $this->apoderados->map(fn ($guardian): array => [
                ...ApoderadoResource::make($guardian)->resolve($request),
                'vinculo' => [
                    'parentesco' => $guardian->pivot->parentesco,
                    'es_responsable_economico' => $guardian->pivot->es_responsable_economico,
                    'es_contacto_emergencia' => $guardian->pivot->es_contacto_emergencia,
                    'autorizado_recojo' => $guardian->pivot->autorizado_recojo,
                    'vive_con_estudiante' => $guardian->pivot->vive_con_estudiante,
                ],
            ])->values()->all()),
            'matriculas' => $this->whenLoaded('matriculas', fn (): array => $this->matriculas->map(fn ($enrollment): array => [
                'id' => $enrollment->id,
                'codigo_matricula' => $enrollment->codigo_matricula,
                'anio_escolar_id' => $enrollment->anio_escolar_id,
                'estado' => $enrollment->estado,
                'seccion' => $enrollment->seccion ? [
                    'id' => $enrollment->seccion->id,
                    'nombre' => $enrollment->seccion->nombre,
                    'grado' => $enrollment->seccion->grado?->nombre,
                    'nivel' => $enrollment->seccion->grado?->nivel?->nombre,
                ] : null,
            ])->values()->all()),
        ];
    }
}
