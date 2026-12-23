<?php

declare(strict_types=1);

namespace App\Http\Requests\Institutional;

use App\Models\Sede;
use Illuminate\Validation\Rule;

class UpdateSedeRequest extends InstitutionalRequest
{
    public function rules(): array
    {
        $routeSede = $this->route('sede');
        $sedeId = $routeSede instanceof Sede ? $routeSede->id : $routeSede;

        return [
            'codigo_local' => [
                'nullable', 'string', 'max:10',
                Rule::unique('sedes', 'codigo_local')
                    ->where('institucion_id', $this->institutionalId())
                    ->ignore($sedeId),
            ],
            'nombre' => ['required', 'string', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'ubigeo' => ['nullable', 'regex:/^\d{6}$/'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'serie_boleta' => ['sometimes', 'regex:/^[BF][A-Z0-9]{3}$/'],
            'serie_factura' => ['sometimes', 'regex:/^[BF][A-Z0-9]{3}$/'],
            'serie_nota_credito_boleta' => ['sometimes', 'regex:/^BC[A-Z0-9]{2}$/'],
            'serie_nota_credito_factura' => ['sometimes', 'regex:/^FC[A-Z0-9]{2}$/'],
            'es_principal' => ['required', 'boolean'],
            'activo' => ['required', 'boolean'],
        ];
    }
}
