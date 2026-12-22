<?php

declare(strict_types=1);

namespace App\Http\Requests\Audit;

use App\Models\Institucion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AuditIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');
        return (bool) $this->user()?->es_superadmin
            ? Gate::allows('audit.viewGlobal')
            : $institution instanceof Institucion && Gate::allows('audit.viewInstitution', $institution);
    }

    public function rules(): array
    {
        return [
            'accion' => ['nullable', 'string', 'max:100'],
            'tabla_afectada' => ['nullable', 'string', 'max:80'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'institucion_id' => ['nullable', 'integer', 'exists:instituciones,id'],
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date', 'after_or_equal:fecha_desde'],
        ];
    }
}
