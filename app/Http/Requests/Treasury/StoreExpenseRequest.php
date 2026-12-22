<?php

declare(strict_types=1);

namespace App\Http\Requests\Treasury;

class StoreExpenseRequest extends TreasuryManageRequest
{
    public function rules(): array
    {
        return [
            'ruc_proveedor' => ['nullable', 'string', 'max:15'],
            'razon_social_proveedor' => ['required', 'string', 'max:180'],
            'concepto_egreso' => ['required', 'string', 'max:255'],
            'tipo_documento_sustento' => ['required', 'in:factura,boleta,recibo_honorarios,vale_interno'],
            'numero_documento' => ['required', 'string', 'max:80'],
            'monto' => ['required', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
            'fecha_egreso' => ['required', 'date', 'before_or_equal:today'],
        ];
    }
}
