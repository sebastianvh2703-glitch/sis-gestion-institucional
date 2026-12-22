<?php

declare(strict_types=1);

namespace App\Http\Requests\Treasury;

class CloseCashRequest extends TreasuryManageRequest
{
    public function rules(): array
    {
        return [
            'monto_fisico_declarado' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
