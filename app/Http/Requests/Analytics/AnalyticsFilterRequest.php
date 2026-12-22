<?php

declare(strict_types=1);

namespace App\Http\Requests\Analytics;

use App\Models\Institucion;
use Illuminate\Foundation\Http\FormRequest;

class AnalyticsFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');

        return $institution instanceof Institucion
            && ($this->user()?->can('analytics.view', $institution) ?? false);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'sede_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'anio_escolar_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'periodo_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'nivel_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }
}
