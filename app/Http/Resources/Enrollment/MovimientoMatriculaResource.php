<?php

declare(strict_types=1);

namespace App\Http\Resources\Enrollment;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovimientoMatriculaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matricula_id' => $this->matricula_id,
            'seccion_origen_id' => $this->seccion_origen_id,
            'seccion_destino_id' => $this->seccion_destino_id,
            'tipo_movimiento' => $this->tipo_movimiento,
            'motivo' => $this->motivo,
            'fecha_efectiva' => $this->fecha_efectiva?->toDateString(),
            'usuario' => $this->whenLoaded('usuario', fn (): ?array => $this->usuario ? [
                'id' => $this->usuario->id,
                'nombre' => $this->usuario->name,
            ] : null),
            'seccion_origen' => $this->whenLoaded('seccionOrigen', fn (): ?array => $this->seccionOrigen ? [
                'id' => $this->seccionOrigen->id,
                'nombre' => $this->seccionOrigen->nombre,
            ] : null),
            'seccion_destino' => $this->whenLoaded('seccionDestino', fn (): ?array => $this->seccionDestino ? [
                'id' => $this->seccionDestino->id,
                'nombre' => $this->seccionDestino->nombre,
            ] : null),
        ];
    }
}
