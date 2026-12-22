<?php

declare(strict_types=1);

namespace App\Http\Resources\Audit;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'institucion' => $this->institucion?->nombre_comercial ?? $this->institucion?->razon_social ?? 'Plataforma SaaS',
            'accion' => $this->accion,
            'tabla_afectada' => $this->tabla_afectada,
            'registro_id' => (int) $this->registro_id,
            'usuario' => $this->user?->name ?? 'Sistema',
            'user_id' => $this->user_id === null ? null : (int) $this->user_id,
            'created_at' => $this->created_at?->toIso8601String(),
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'valores_anteriores_json' => $this->valores_anteriores_json,
            'valores_nuevos_json' => $this->valores_nuevos_json,
        ];
    }
}
