<?php

declare(strict_types=1);

namespace App\Http\Requests\Treasury;

use Illuminate\Support\Facades\Gate;

abstract class TreasuryManageRequest extends TreasuryRequest
{
    public function authorize(): bool
    {
        return parent::authorize()
            && $this->institution() !== null
            && Gate::allows('treasury.manage', $this->institution());
    }
}
