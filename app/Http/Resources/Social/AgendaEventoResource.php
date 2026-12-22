<?php

declare(strict_types=1);

namespace App\Http\Resources\Social;

use App\Models\Apoderado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AgendaEventoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $student = $this->matricula?->estudiante;
        $guardianId = $request->attributes->get('social.guardian_id');
        $guardianLinked = $guardianId !== null && $student?->apoderados?->contains(fn (Apoderado $guardian): bool => (int) $guardian->id === (int) $guardianId);
        $canSign = (bool) $request->attributes->get('social.can_sign_agenda', false)
            && $guardianLinked && $this->requiere_firma_padre && $this->fecha_firma_lectura === null;

        return [
            'id' => (int) $this->id, 'tipo' => $this->tipo, 'titulo' => $this->titulo, 'descripcion' => $this->descripcion,
            'sticker_codigo' => $this->sticker_codigo, 'fecha_evento' => $this->fecha_evento?->toDateString(),
            'fecha_entrega' => $this->fecha_entrega?->toIso8601String(), 'requiere_firma_padre' => (bool) $this->requiere_firma_padre,
            'firmado' => $this->fecha_firma_lectura !== null, 'fecha_firma_lectura' => $this->fecha_firma_lectura?->toIso8601String(),
            'can_sign' => $canSign,
            'estudiante' => trim(($student?->nombres ?? '').' '.($student?->apellido_paterno ?? '').' '.($student?->apellido_materno ?? '')),
            'seccion' => $this->matricula?->seccion?->grado?->nivel?->nombre.' · '.$this->matricula?->seccion?->grado?->nombre.' · '.$this->matricula?->seccion?->nombre,
            'autor' => $this->autor?->name,
        ];
    }
}
