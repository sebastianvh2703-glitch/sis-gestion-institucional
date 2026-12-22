<?php

declare(strict_types=1);

namespace App\Http\Requests\Evaluation;

class LoadGradeMatrixRequest extends EvaluationRequest
{
    public function rules(): array
    {
        return [
            'periodo_id' => ['required', 'integer', 'exists:periodos_evaluacion,id'],
            'asignacion_docente_id' => ['required', 'integer', 'exists:asignaciones_docentes,id'],
        ];
    }
}
