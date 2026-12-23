<?php

declare(strict_types=1);

namespace App\Http\Requests\Treasury;

class TreasuryActionRequest extends TreasuryManageRequest
{
    public function rules(): array
    {
        return ['motivo_anulacion' => ['sometimes', 'nullable', 'string', 'max:255']];
    }
}
