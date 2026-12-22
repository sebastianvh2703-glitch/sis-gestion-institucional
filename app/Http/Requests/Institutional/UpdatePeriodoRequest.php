<?php

declare(strict_types=1);

namespace App\Http\Requests\Institutional;

use App\Models\PeriodoEvaluacion;
use Illuminate\Validation\Rule;

class UpdatePeriodoRequest extends InstitutionalRequest
{
    public function rules(): array
    {
        $period = $this->route('periodo');
        $periodId = $period instanceof PeriodoEvaluacion ? $period->id : $period;
        $yearId = $period instanceof PeriodoEvaluacion ? $period->anio_escolar_id : null;

        return [
            'tipo_periodo' => ['required', 'in:bimestre,trimestre,semestre'],
            'nombre' => ['required', 'string', 'max:80'],
            'numero_orden' => [
                'required', 'integer', 'between:1,12',
                Rule::unique('periodos_evaluacion', 'numero_orden')
                    ->where('anio_escolar_id', $yearId)
                    ->ignore($periodId),
            ],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
        ];
    }
}
