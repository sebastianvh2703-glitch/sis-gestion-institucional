<?php

declare(strict_types=1);

namespace App\Http\Requests\Institutional;

use Illuminate\Validation\Rule;

class StoreSedeRequest extends InstitutionalRequest
{
    public function rules(): array
    {
        return [
            'codigo_local' => [
                'nullable', 'string', 'max:10',
                Rule::unique('sedes', 'codigo_local')->where('institucion_id', $this->institutionalId()),
            ],
            'nombre' => ['required', 'string', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'ubigeo' => ['nullable', 'regex:/^\d{6}$/'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'es_principal' => ['required', 'boolean'],
            'activo' => ['required', 'boolean'],
        ];
    }
}
