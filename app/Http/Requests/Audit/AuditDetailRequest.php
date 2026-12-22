<?php

declare(strict_types=1);

namespace App\Http\Requests\Audit;

use App\Models\Institucion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AuditDetailRequest extends FormRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');
        return (bool) $this->user()?->es_superadmin
            ? Gate::allows('audit.viewGlobal')
            : $institution instanceof Institucion && Gate::allows('audit.viewInstitution', $institution);
    }

    public function rules(): array { return []; }
}
