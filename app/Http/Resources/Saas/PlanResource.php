<?php

declare(strict_types=1);

namespace App\Http\Resources\Saas;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'slug' => $this->slug,
            'nombre' => $this->nombre,
            'precio_mensual' => (string) $this->precio_mensual,
            'precio_anual' => (string) $this->precio_anual,
            'max_sedes' => (int) $this->max_sedes,
            'max_estudiantes' => (int) $this->max_estudiantes,
            'max_almacenamiento_mb' => (int) $this->max_almacenamiento_mb,
            'marca_blanca' => (bool) $this->marca_blanca,
            'modulos_habilitados_json' => $this->modulos_habilitados_json ?? [],
            'activo' => (bool) $this->activo,
            'suscripciones_count' => (int) ($this->suscripciones_count ?? 0),
        ];
    }
}
