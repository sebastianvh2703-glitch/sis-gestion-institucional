<?php

declare(strict_types=1);

namespace App\Http\Requests\Risk;

use App\Models\Institucion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateRiskAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');
        return $institution instanceof Institucion && Gate::allows('risk.manage', $institution);
    }

    public function rules(): array
    {
        return [
            'estado_atencion' => ['required', Rule::in(['pendiente', 'en_seguimiento', 'resuelto'])],
            'responsable_atencion_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
