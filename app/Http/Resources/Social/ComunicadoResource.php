<?php

declare(strict_types=1);

namespace App\Http\Resources\Social;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComunicadoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id, 'titulo' => $this->titulo,
            'contenido_html' => $this->contenido_seguro,
            'segmento' => [
                'sede' => $this->sede?->nombre, 'nivel' => $this->nivel?->nombre,
                'grado' => $this->grado?->nombre, 'seccion' => $this->seccion?->nombre,
            ],
            'autor' => $this->autor?->name, 'fijado' => (bool) $this->fijado,
            'permite_comentarios' => (bool) $this->permite_comentarios,
            'fecha_publicacion' => $this->fecha_publicacion?->toIso8601String(),
        ];
    }
}
