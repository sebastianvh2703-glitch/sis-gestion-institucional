<?php

declare(strict_types=1);

namespace App\Http\Requests\Social;

use Illuminate\Support\Facades\Gate;

class PublishComunicadoRequest extends SocialRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->institution() !== null
            && Gate::allows('social.publishCommunications', $this->institution());
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:180'],
            'contenido_html' => ['required', 'string', 'max:30000'],
            'sede_id' => ['nullable', 'integer'], 'nivel_id' => ['nullable', 'integer'],
            'grado_id' => ['nullable', 'integer'], 'seccion_id' => ['nullable', 'integer'],
            'permite_comentarios' => ['sometimes', 'boolean'], 'fijado' => ['sometimes', 'boolean'],
        ];
    }
}
