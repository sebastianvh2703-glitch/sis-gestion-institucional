<?php

declare(strict_types=1);

namespace App\Http\Requests\Enrollment;

use App\Http\Requests\DataTableRequest;
use App\Models\Institucion;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class EnrollmentTableRequest extends DataTableRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');
        return $institution instanceof Institucion && Gate::allows('viewEnrollments', $institution);
    }

    public function rules(): array
    {
        return self::commonRules() + [
            'nivel' => ['nullable', 'string', 'max:80'],
            'grado' => ['nullable', 'integer', 'min:1'],
            'seccion' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', Rule::in(['pre_matriculado', 'matriculado', 'retirado', 'trasladado_salida'])],
        ];
    }
}
