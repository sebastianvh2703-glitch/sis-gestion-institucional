<?php

declare(strict_types=1);

namespace App\Http\Requests\Evaluation;

use Illuminate\Support\Facades\Gate;

class EvaluationActionRequest extends EvaluationRequest
{
    public function authorize(): bool
    {
        return parent::authorize()
            && $this->institution() !== null
            && Gate::allows('evaluation.manageCriteria', $this->institution());
    }

    public function rules(): array
    {
        return [];
    }
}
