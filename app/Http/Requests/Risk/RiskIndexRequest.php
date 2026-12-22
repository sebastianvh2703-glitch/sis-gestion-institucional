<?php

declare(strict_types=1);

namespace App\Http\Requests\Risk;

use App\Models\Institucion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RiskIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');
        return $institution instanceof Institucion && Gate::allows('risk.view', $institution);
    }

    public function rules(): array
    {
        return [
            'severidad' => ['nullable', Rule::in(['critico', 'alto', 'medio', 'bajo'])],
            'tipo_riesgo' => ['nullable', Rule::in(['academico', 'asistencia', 'conductual', 'financiero_morosidad', 'integral'])],
            'estado_atencion' => ['nullable', Rule::in(['pendiente', 'en_seguimiento', 'resuelto'])],
        ];
    }
}
