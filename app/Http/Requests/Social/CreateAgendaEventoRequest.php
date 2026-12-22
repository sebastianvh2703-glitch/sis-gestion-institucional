<?php

declare(strict_types=1);

namespace App\Http\Requests\Social;

use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CreateAgendaEventoRequest extends SocialRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->institution() !== null
            && Gate::allows('social.manageAgenda', $this->institution());
    }

    public function rules(): array
    {
        return [
            'matricula_id' => ['required', 'integer'],
            'tipo' => ['required', Rule::in(['tarea', 'conducta_positiva', 'conducta_negativa', 'incidencia_medica', 'comunicado_aula', 'citacion'])],
            'titulo' => ['required', 'string', 'max:180'], 'descripcion' => ['required', 'string', 'max:10000'],
            'sticker_codigo' => ['nullable', 'string', 'max:50'], 'fecha_evento' => ['required', 'date'],
            'fecha_entrega' => ['nullable', 'date'], 'requiere_firma_padre' => ['sometimes', 'boolean'],
        ];
    }
}
