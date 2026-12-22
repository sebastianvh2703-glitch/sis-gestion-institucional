<?php

declare(strict_types=1);

namespace App\Http\Requests\Saas;

use Illuminate\Validation\Rule;

class UpdateSubscriptionRequest extends SaasRequest
{
    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'integer', 'exists:planes_suscripcion,id'],
            'ciclo' => ['required', Rule::in(['trial', 'mensual', 'anual'])],
            'estado' => ['required', Rule::in(['trial', 'activa', 'por_vencer', 'suspendida'])],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'limites_override_json' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
