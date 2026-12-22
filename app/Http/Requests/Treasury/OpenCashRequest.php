<?php

declare(strict_types=1);

namespace App\Http\Requests\Treasury;

class OpenCashRequest extends TreasuryManageRequest
{
    public function rules(): array
    {
        return [
            'monto_inicial' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
