<?php

declare(strict_types=1);

namespace App\Http\Requests\Institutional;

use App\Models\AnioEscolar;
use Illuminate\Validation\Rule;

class UpdateAnioEscolarRequest extends InstitutionalRequest
{
    public function rules(): array
    {
        $routeYear = $this->route('anioEscolar');
        $yearId = $routeYear instanceof AnioEscolar ? $routeYear->id : $routeYear;

        return [
            'anio' => [
                'required', 'integer', 'between:2000,2100',
                Rule::unique('anios_escolares', 'anio')
                    ->where('institucion_id', $this->institutionalId())
                    ->ignore($yearId),
            ],
            'nombre' => ['required', 'string', 'max:100'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'permitir_notas_extemporaneas' => ['required', 'boolean'],
        ];
    }
}
