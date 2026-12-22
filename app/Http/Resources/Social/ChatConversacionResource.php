<?php

declare(strict_types=1);

namespace App\Http\Resources\Social;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

class ChatConversacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $institution = $request->attributes->get('institution');
        $canBlock = $institution !== null && Gate::allows('social.blockChat', $institution);
        $student = $this->estudianteReferencia;

        return [
            'id' => (int) $this->id, 'estado' => $this->estado, 'tipo' => $this->tipo,
            'estudiante' => trim(($student?->nombres ?? '').' '.($student?->apellido_paterno ?? '').' '.($student?->apellido_materno ?? '')),
            'participantes' => $this->participantes->map(fn ($participant): array => [
                'id' => (int) $participant->user_id, 'nombre' => $participant->user?->name, 'rol' => $participant->rol_en_chat,
            ])->values()->all(),
            'ultimo_mensaje' => $this->ultimoMensaje?->contenido,
            'ultimo_mensaje_at' => $this->ultimo_mensaje_at?->toIso8601String(),
            'puede_bloquear' => $canBlock,
        ];
    }
}
