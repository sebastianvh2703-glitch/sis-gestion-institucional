<?php

declare(strict_types=1);

namespace App\Http\Requests\Institutional;

class GeneratePeriodosRequest extends InstitutionalRequest
{
    public function rules(): array
    {
        return ['tipo_periodo' => ['required', 'in:bimestre,trimestre,semestre']];
    }
}
