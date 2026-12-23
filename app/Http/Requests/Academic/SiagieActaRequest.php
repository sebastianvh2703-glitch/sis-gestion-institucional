<?php

declare(strict_types=1);

namespace App\Http\Requests\Academic;

use App\Models\Institucion;
use Illuminate\Foundation\Http\FormRequest;

class SiagieActaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');

        return $institution instanceof Institucion
            && ($this->user()?->can('siagie.acta', $institution) ?? false);
    }

    public function rules(): array
    {
        return [
            'periodo_id' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
