<?php

declare(strict_types=1);

namespace App\Http\Requests\Social;

use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ComunicadoFeedRequest extends SocialRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->institution() !== null
            && Gate::allows('social.viewCommunications', $this->institution());
    }

    public function rules(): array
    {
        return [
            'sede_id' => ['nullable', 'integer'], 'nivel_id' => ['nullable', 'integer'],
            'grado_id' => ['nullable', 'integer'], 'seccion_id' => ['nullable', 'integer'],
            'alcance' => ['nullable', Rule::in(['institucion', 'sede', 'nivel', 'grado', 'seccion'])],
        ];
    }
}
