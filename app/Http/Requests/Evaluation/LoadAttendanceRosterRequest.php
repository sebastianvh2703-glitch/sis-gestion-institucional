<?php

declare(strict_types=1);

namespace App\Http\Requests\Evaluation;

class LoadAttendanceRosterRequest extends EvaluationRequest
{
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'seccion_id' => ['required', 'integer', 'exists:secciones,id'],
            'asignacion_docente_id' => ['nullable', 'integer', 'exists:asignaciones_docentes,id'],
        ];
    }
}
