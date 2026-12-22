<?php

declare(strict_types=1);

namespace App\Http\Requests\Evaluation;

class ListEvaluationAssignmentsRequest extends EvaluationRequest
{
    public function rules(): array
    {
        return [
            'seccion_id' => ['required', 'integer', 'exists:secciones,id'],
        ];
    }
}
