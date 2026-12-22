<?php

declare(strict_types=1);

namespace App\Http\Requests\Treasury;

use Illuminate\Validation\Validator;

class GenerateFeesRequest extends TreasuryManageRequest
{
    public function rules(): array
    {
        return [
            'concepto_id' => ['required', 'integer', 'exists:conceptos_cobro,id'],
            'seccion_id' => ['nullable', 'integer', 'exists:secciones,id'],
            'grado_id' => ['nullable', 'integer', 'exists:grados,id'],
            'descripcion_cuota' => ['required', 'string', 'max:180'],
            'fecha_emision' => ['required', 'date'],
            'fecha_vencimiento' => ['required', 'date', 'after_or_equal:fecha_emision'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ((bool) $this->filled('seccion_id') === (bool) $this->filled('grado_id')) {
                $validator->errors()->add('seccion_id', 'Selecciona exactamente una sección o un grado para emitir las cuotas.');
            }
        });
    }
}
