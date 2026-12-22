<?php

declare(strict_types=1);

namespace App\Http\Requests\Social;

use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AgendaFeedRequest extends SocialRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->institution() !== null
            && Gate::allows('social.viewAgenda', $this->institution());
    }

    public function rules(): array
    {
        return [
            'seccion_id' => ['nullable', 'integer'], 'estudiante_id' => ['nullable', 'integer'],
            'tipo' => ['nullable', Rule::in(['tarea', 'conducta_positiva', 'conducta_negativa', 'incidencia_medica', 'comunicado_aula', 'citacion'])],
        ];
    }
}
