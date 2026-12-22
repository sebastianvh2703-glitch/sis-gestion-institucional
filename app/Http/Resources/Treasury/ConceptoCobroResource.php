<?php

declare(strict_types=1);

namespace App\Http\Resources\Treasury;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConceptoCobroResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'codigo_interno' => $this->codigo_interno,
            'nombre' => $this->nombre,
            'tipo' => $this->tipo,
            'monto_base' => $this->monto_base,
            'afecto_mora' => (bool) $this->afecto_mora,
            'mora_diaria' => $this->mora_diaria,
            'codigo_producto_sunat' => $this->codigo_producto_sunat,
            'activo' => (bool) $this->activo,
            'cuentas_count' => (int) ($this->cuentas_count ?? 0),
        ];
    }
}
