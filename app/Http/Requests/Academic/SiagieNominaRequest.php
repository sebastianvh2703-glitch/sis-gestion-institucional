<?php

declare(strict_types=1);

namespace App\Http\Requests\Academic;

use App\Models\Institucion;
use Illuminate\Foundation\Http\FormRequest;

class SiagieNominaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');

        return $institution instanceof Institucion
            && ($this->user()?->can('siagie.nomina', $institution) ?? false);
    }

    public function rules(): array
    {
        return [];
    }
}
