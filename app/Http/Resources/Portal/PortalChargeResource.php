<?php

declare(strict_types=1);

namespace App\Http\Resources\Portal;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PortalChargeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'concepto' => $this->descripcion_cuota,
            'fecha_vencimiento' => $this->fecha_vencimiento?->format('d/m/Y'),
            'monto_total' => $this->monto_total,
            'saldo_pendiente' => $this->saldo_pendiente,
            'estado' => $this->estado,
        ];
    }
}
