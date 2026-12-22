<?php

declare(strict_types=1);

namespace App\Http\Resources\Portal;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PortalReceiptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fecha' => $this->fecha_pago?->format('d/m/Y H:i'),
            'numero' => $this->comprobante?->serie
                ? $this->comprobante->serie.'-'.str_pad((string) $this->comprobante->correlativo, 8, '0', STR_PAD_LEFT)
                : $this->numero_operacion_interna,
            'comprobante_id' => $this->comprobante?->id,
            'monto_aplicado' => $this->portal_monto_aplicado ?? $this->monto_pagado,
            'estado' => $this->estado,
            'ticket_url' => $this->portal_ticket_url ?? null,
        ];
    }
}
