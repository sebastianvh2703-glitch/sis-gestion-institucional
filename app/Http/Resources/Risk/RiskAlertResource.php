<?php

declare(strict_types=1);

namespace App\Http\Resources\Risk;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RiskAlertResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $student = $this->matricula?->estudiante;
        $section = $this->matricula?->seccion;

        return [
            'id' => (int) $this->id,
            'matricula_id' => (int) $this->matricula_id,
            'estudiante' => trim(($student?->nombres ?? '').' '.($student?->apellido_paterno ?? '').' '.($student?->apellido_materno ?? '')),
            'seccion' => trim(($section?->grado?->nivel?->nombre ?? '').' · '.($section?->grado?->nombre ?? '').' · '.($section?->nombre ?? '')),
            'tipo_riesgo' => $this->tipo_riesgo,
            'nivel_severidad' => $this->nivel_severidad,
            'puntaje_riesgo' => (float) $this->puntaje_riesgo,
            'factores_detectados_json' => $this->factores_detectados_json,
            'origen_deteccion' => $this->origen_deteccion,
            'estado_atencion' => $this->estado_atencion,
            'responsable_atencion_id' => $this->responsable_atencion_id === null ? null : (int) $this->responsable_atencion_id,
            'responsable' => $this->responsable?->name,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
