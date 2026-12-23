<?php

declare(strict_types=1);

namespace App\Http\Requests\Treasury;

use App\Http\Requests\DataTableRequest;
use Illuminate\Validation\Rule;

class TreasuryTableRequest extends TreasuryRequest
{
    public function rules(): array
    {
        return DataTableRequest::commonRules() + [
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'estado_sunat' => ['nullable', Rule::in(['pendiente_envio', 'aceptado', 'rechazado', 'anulado', 'anulado_comunicacion_baja'])],
        ];
    }
}
