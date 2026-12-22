<?php

declare(strict_types=1);

namespace App\Http\Resources\Social;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatMensajeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $canModerate = (bool) $request->attributes->get('social.can_moderate_chat', false);

        return [
            'id' => (int) $this->id, 'tipo_mensaje' => $this->tipo_mensaje, 'contenido' => $this->contenido,
            'remitente_id' => (int) $this->remitente_id, 'remitente' => $this->remitente?->name,
            'fecha' => $this->created_at?->toIso8601String(), 'propio' => (int) $this->remitente_id === (int) $request->user()?->id,
            'flag_auditoria_alerta' => $canModerate && (bool) $this->flag_auditoria_alerta,
            'motivo_alerta' => $canModerate ? $this->motivo_alerta : null,
        ];
    }
}
