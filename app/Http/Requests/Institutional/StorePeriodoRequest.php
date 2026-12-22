<?php

declare(strict_types=1);

namespace App\Http\Requests\Institutional;

use App\Models\AnioEscolar;
use Illuminate\Validation\Rule;

class StorePeriodoRequest extends InstitutionalRequest
{
    public function rules(): array
    {
        $year = $this->route('anioEscolar');
        $yearId = $year instanceof AnioEscolar ? $year->id : $year;

        return [
            'tipo_periodo' => ['required', 'in:bimestre,trimestre,semestre'],
            'nombre' => ['required', 'string', 'max:80'],
            'numero_orden' => [
                'required', 'integer', 'between:1,12',
                Rule::unique('periodos_evaluacion', 'numero_orden')->where('anio_escolar_id', $yearId),
            ],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
        ];
    }
}
