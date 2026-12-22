<?php

declare(strict_types=1);

namespace App\Http\Resources\Portal;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PortalGradeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'area' => $this->competencia?->area?->nombre ?? 'Área curricular',
            'competencia' => $this->competencia?->nombre ?? 'Competencia',
            'periodo' => $this->periodo?->nombre ?? 'Período',
            'orden_periodo' => $this->periodo?->numero_orden ?? 0,
            'literal' => $this->nivel_logro_literal,
            'numerico' => $this->promedio_numerico,
            'conclusion' => $this->conclusion_descriptiva,
        ];
    }
}
