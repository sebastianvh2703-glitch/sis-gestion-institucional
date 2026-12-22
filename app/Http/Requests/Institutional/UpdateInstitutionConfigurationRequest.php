<?php

declare(strict_types=1);

namespace App\Http\Requests\Institutional;

class UpdateInstitutionConfigurationRequest extends InstitutionalRequest
{
    public function rules(): array
    {
        return [
            'razon_social' => ['required', 'string', 'max:180'],
            'nombre_comercial' => ['nullable', 'string', 'max:150'],
            'codigo_modular_general' => ['nullable', 'string', 'max:15'],
            'direccion_fiscal' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email_contacto' => ['nullable', 'email:rfc', 'max:150'],
            'configuracion' => ['required', 'array'],
            'configuracion.moneda' => ['required', 'in:PEN,USD'],
            'configuracion.zona_horaria' => ['required', 'timezone:all'],
            'configuracion.redondeo' => ['required', 'integer', 'between:0,4'],
            'logo' => ['sometimes', 'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ];
    }
}
