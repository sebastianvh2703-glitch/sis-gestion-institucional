<?php

declare(strict_types=1);

namespace App\Http\Resources\Evaluation;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvaluationCriterionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'malla_curricular_id' => $this->malla_curricular_id,
            'competencia_id' => $this->competencia_id,
            'periodo_id' => $this->periodo_id,
            'tipo_matriz' => $this->tipo_matriz,
            'nombre' => $this->nombre,
            'peso_porcentual' => $this->peso_porcentual,
            'orden' => $this->orden,
            'area' => $this->whenLoaded('malla', fn (): ?string => $this->malla?->area?->nombre),
            'grado' => $this->whenLoaded('malla', fn (): ?string => $this->malla?->grado?->nombre),
            'nivel' => $this->whenLoaded('malla', fn (): ?string => $this->malla?->grado?->nivel?->nombre),
            'competencia' => $this->whenLoaded('competencia', fn (): ?string => $this->competencia?->nombre),
            'periodo' => $this->whenLoaded('periodo', fn (): ?string => $this->periodo?->nombre),
        ];
    }
}
