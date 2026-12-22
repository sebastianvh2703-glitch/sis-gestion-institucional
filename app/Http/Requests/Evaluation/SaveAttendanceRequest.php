<?php

declare(strict_types=1);

namespace App\Http\Requests\Evaluation;

use Illuminate\Validation\Rule;

class SaveAttendanceRequest extends EvaluationRequest
{
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'seccion_id' => ['required', 'integer', 'exists:secciones,id'],
            'asignacion_docente_id' => ['nullable', 'integer', 'exists:asignaciones_docentes,id'],
            'asistencias' => ['required', 'array', 'min:1', 'max:200'],
            'asistencias.*.matricula_id' => ['required', 'integer', 'distinct', 'exists:matriculas,id'],
            'asistencias.*.estado' => ['required', Rule::in([
                'presente', 'tardanza_injustificada', 'tardanza_justificada', 'falta_injustificada', 'falta_justificada',
            ])],
            'asistencias.*.hora_registro' => ['nullable', 'date_format:H:i'],
            'asistencias.*.observacion' => ['nullable', 'string', 'max:255'],
        ];
    }
}
