<?php

declare(strict_types=1);

namespace App\Http\Requests\Enrollment;

use App\Http\Requests\DataTableRequest;
use App\Models\Institucion;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StudentTableRequest extends DataTableRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');
        return $institution instanceof Institucion && Gate::allows('viewStudents', $institution);
    }

    public function rules(): array
    {
        return self::commonRules() + [
            'estado' => ['nullable', Rule::in(['activo', 'retirado', 'trasladado', 'egresado'])],
        ];
    }
}
