<?php

declare(strict_types=1);

namespace App\Http\Requests\Treasury;

use Illuminate\Validation\Rule;

class TreasuryMovementsRequest extends TreasuryRequest
{
    public function rules(): array
    {
        return [
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'estado_sunat' => ['nullable', Rule::in(['pendiente_envio', 'aceptado', 'rechazado', 'anulado', 'anulado_comunicacion_baja'])],
        ];
    }
}
