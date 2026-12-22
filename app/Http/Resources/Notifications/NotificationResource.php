<?php

declare(strict_types=1);

namespace App\Http\Resources\Notifications;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    /** @return array<string,mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'modulo' => $this->modulo,
            'tipo' => $this->tipo,
            'prioridad' => $this->prioridad,
            'titulo' => $this->titulo,
            'mensaje' => $this->mensaje,
            'url_accion' => $this->url_accion,
            'leida_at' => $this->leida_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'fecha_relativa' => $this->created_at?->diffForHumans(),
        ];
    }
}
