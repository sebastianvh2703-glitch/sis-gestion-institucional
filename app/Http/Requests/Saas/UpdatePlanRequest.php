<?php

declare(strict_types=1);

namespace App\Http\Requests\Saas;

use Illuminate\Validation\Rule;

class UpdatePlanRequest extends SaasRequest
{
    private const MODULES = [
        'institucional', 'academica', 'asistencia', 'tesoreria', 'agenda', 'chat', 'social',
        'comunicados', 'analitica_avanzada', 'asistente_ia', 'alertas_riesgo',
    ];

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'precio_mensual' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'precio_anual' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'max_sedes' => ['required', 'integer', 'min:1', 'max:65535'],
            'max_estudiantes' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'max_almacenamiento_mb' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'marca_blanca' => ['required', 'boolean'],
            'modulos_habilitados' => ['present', 'array'],
            'modulos_habilitados.*' => ['string', Rule::in(self::MODULES)],
            'activo' => ['required', 'boolean'],
        ];
    }
}
