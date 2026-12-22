<?php

declare(strict_types=1);

namespace App\Http\Resources\Saas;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaasInstitutionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $subscription = $this->suscripcionVigente;

        return [
            'id' => (int) $this->id,
            'ruc' => $this->ruc,
            'razon_social' => $this->razon_social,
            'nombre_comercial' => $this->nombre_comercial,
            'activo' => (bool) $this->activo,
            'sedes' => (int) ($this->sedes_count ?? 0),
            'estudiantes' => (int) ($this->estudiantes_count ?? 0),
            'plan' => $subscription?->plan?->nombre ?? 'Sin plan',
            'plan_id' => $subscription?->plan_id === null ? null : (int) $subscription->plan_id,
            'ciclo' => $subscription?->ciclo,
            'fecha_inicio' => $subscription?->fecha_inicio?->toDateString(),
            'fecha_fin' => $subscription?->fecha_fin?->toDateString(),
            'estado_suscripcion' => $subscription?->estado ?? 'sin_suscripcion',
            'limites_override_json' => $subscription?->limites_override_json,
        ];
    }
}
