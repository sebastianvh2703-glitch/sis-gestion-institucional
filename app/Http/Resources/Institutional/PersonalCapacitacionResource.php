<?php

declare(strict_types=1);

namespace App\Http\Resources\Institutional;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PersonalCapacitacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'titulo' => $this->titulo,
            'institucion_emisora' => $this->institucion_emisora,
            'horas_lectivas' => $this->horas_lectivas,
            'fecha_obtencion' => $this->fecha_obtencion?->toDateString(),
            'certificado_url' => $this->archivo_certificado_path !== null
                ? route('administration.personal.training.download', ['personal' => $this->personal_id, 'capacitacion' => $this->id])
                : null,
        ];
    }
}
