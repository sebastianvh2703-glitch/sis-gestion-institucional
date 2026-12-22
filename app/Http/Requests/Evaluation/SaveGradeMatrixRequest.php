<?php

declare(strict_types=1);

namespace App\Http\Requests\Evaluation;

use Illuminate\Validation\Validator;
use Illuminate\Validation\Rule;

class SaveGradeMatrixRequest extends EvaluationRequest
{
    public function rules(): array
    {
        return [
            'asignacion_docente_id' => ['required', 'integer', 'exists:asignaciones_docentes,id'],
            'periodo_id' => ['required', 'integer', 'exists:periodos_evaluacion,id'],
            'calificaciones' => ['required', 'array', 'min:1', 'max:200'],
            'calificaciones.*.matricula_id' => ['required', 'integer', 'distinct', 'exists:matriculas,id'],
            'calificaciones.*.notas' => ['required', 'array', 'max:100'],
            'calificaciones.*.notas.*.criterio_id' => ['required', 'integer', 'exists:criterios_evaluacion,id'],
            'calificaciones.*.notas.*.valor_literal' => ['nullable', 'string', 'max:5'],
            'calificaciones.*.notas.*.valor_numerico' => ['nullable', 'numeric', 'between:0,20'],
            'calificaciones.*.notas.*.comentario_docente' => ['nullable', 'string', 'max:2000'],
            'calificaciones.*.notas.*.origen' => ['required', Rule::in(['manual', 'excel_paste'])],
            'calificaciones.*.conclusiones' => ['required', 'array', 'max:50'],
            'calificaciones.*.conclusiones.*.competencia_id' => ['required', 'integer', 'exists:competencias,id'],
            'calificaciones.*.conclusiones.*.conclusion_descriptiva' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach ((array) $this->input('calificaciones', []) as $row => $student) {
                foreach (['notas' => 'criterio_id', 'conclusiones' => 'competencia_id'] as $collection => $field) {
                    $ids = collect($student[$collection] ?? [])->pluck($field)->filter()->map(fn ($id): string => (string) $id);
                    if ($ids->duplicates()->isNotEmpty()) {
                        $validator->errors()->add("calificaciones.{$row}.{$collection}", 'La grilla contiene criterios o competencias repetidos para el mismo estudiante.');
                    }
                }
            }
        });
    }
}
