<?php

declare(strict_types=1);

namespace App\Http\Requests\Saas;

use Illuminate\Validation\Rule;

class StoreInstitutionOnboardingRequest extends SaasRequest
{
    public function rules(): array
    {
        return [
            'ruc' => ['required', 'digits:11', 'unique:instituciones,ruc'],
            'razon_social' => ['required', 'string', 'max:180'],
            'nombre_comercial' => ['nullable', 'string', 'max:150'],
            'codigo_modular_general' => ['nullable', 'string', 'max:15'],
            'direccion_fiscal' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email_contacto' => ['nullable', 'email', 'max:150'],
            'sede_nombre' => ['required', 'string', 'max:150'],
            'sede_codigo_local' => ['nullable', 'string', 'max:10'],
            'sede_direccion' => ['nullable', 'string', 'max:255'],
            'sede_ubigeo' => ['nullable', 'digits:6'],
            'anio' => ['required', 'integer', 'min:2020', 'max:2100'],
            'anio_fecha_inicio' => ['required', 'date'],
            'anio_fecha_fin' => ['required', 'date', 'after_or_equal:anio_fecha_inicio'],
            'plan_slug' => ['required', Rule::in(['basico', 'pro', 'enterprise'])],
            'ciclo' => ['required', Rule::in(['trial', 'mensual', 'anual'])],
            'admin_nombres' => ['required', 'string', 'max:100'],
            'admin_apellido_paterno' => ['required', 'string', 'max:80'],
            'admin_apellido_materno' => ['nullable', 'string', 'max:80'],
            'admin_dni' => ['required', 'digits:8', 'unique:users,numero_documento'],
            'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_telefono' => ['nullable', 'string', 'max:20'],
            'admin_password' => ['required', 'string', 'min:12', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'admin_dni.unique' => 'El DNI del director ya está registrado. Verifica el documento o la cuenta existente.',
            'admin_email.unique' => 'El correo de acceso del director ya está registrado. Usa una dirección diferente.',
            'admin_password.min' => 'La contraseña inicial debe tener al menos 12 caracteres.',
            'admin_password.confirmed' => 'La confirmación de la contraseña inicial no coincide.',
        ];
    }
}
