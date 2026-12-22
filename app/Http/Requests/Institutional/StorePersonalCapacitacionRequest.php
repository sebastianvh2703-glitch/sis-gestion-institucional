<?php

declare(strict_types=1);

namespace App\Http\Requests\Institutional;

use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StorePersonalCapacitacionRequest extends InstitutionalRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');

        return parent::authorize() && $institution !== null && Gate::allows('managePersonal', $institution);
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:180'],
            'institucion_emisora' => ['nullable', 'string', 'max:180'],
            'horas_lectivas' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'fecha_obtencion' => ['nullable', 'date'],
            'certificado' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
