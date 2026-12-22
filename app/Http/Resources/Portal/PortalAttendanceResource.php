<?php

declare(strict_types=1);

namespace App\Http\Resources\Portal;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PortalAttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'fecha' => $this->fecha?->format('d/m/Y'),
            'estado' => $this->estado,
            'curso' => $this->asignacion?->malla?->area?->nombre ?? 'Asistencia general',
            'observacion' => $this->observacion,
        ];
    }
}
