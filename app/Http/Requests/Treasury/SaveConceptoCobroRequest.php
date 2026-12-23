<?php

declare(strict_types=1);

namespace App\Http\Requests\Treasury;

use Illuminate\Validation\Rule;

class SaveConceptoCobroRequest extends TreasuryManageRequest
{
    public function rules(): array
    {
        return [
            'codigo_interno' => ['required', 'string', 'max:40', Rule::unique('conceptos_cobro', 'codigo_interno')
                ->where('institucion_id', $this->institution()?->id)->ignore($this->route('concepto'))],
            'nombre' => ['required', 'string', 'max:180'],
            'tipo' => ['required', Rule::in(['matricula', 'pension', 'materiales', 'tramite', 'otro'])],
            'monto_base' => ['required', 'numeric', 'min:0.01', 'max:99999999.99', 'decimal:0,2'],
            'afecto_mora' => ['required', 'boolean'],
            'mora_diaria' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'codigo_producto_sunat' => ['nullable', 'string', 'max:30'],
            'tipo_afectacion_igv' => ['sometimes', Rule::in(['20', '10'])],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
