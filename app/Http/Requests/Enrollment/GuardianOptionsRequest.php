<?php

declare(strict_types=1);

namespace App\Http\Requests\Enrollment;

use App\Http\Requests\Institutional\InstitutionalRequest;
use App\Models\Institucion;
use Illuminate\Support\Facades\Gate;

class GuardianOptionsRequest extends InstitutionalRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');
        return parent::authorize()
            && $institution instanceof Institucion
            && Gate::allows('viewStudents', $institution);
    }

    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:100']];
    }
}
