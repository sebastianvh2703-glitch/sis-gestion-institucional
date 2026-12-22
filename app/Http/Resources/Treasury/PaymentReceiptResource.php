<?php

declare(strict_types=1);

namespace App\Http\Resources\Treasury;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentReceiptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'numero_operacion_interna' => $this->numero_operacion_interna,
            'fecha_pago' => $this->fecha_pago?->toIso8601String(),
            'metodo_pago' => $this->metodo_pago,
            'monto_pagado' => $this->monto_pagado,
            'estado' => $this->estado,
            'comprobante' => $this->comprobante ? [
                'id' => (int) $this->comprobante->id,
                'tipo' => $this->comprobante->tipo_comprobante,
                'serie' => $this->comprobante->serie,
                'correlativo' => (int) $this->comprobante->correlativo,
                'estado_sunat' => $this->comprobante->estado_sunat,
            ] : null,
        ];
    }
}
