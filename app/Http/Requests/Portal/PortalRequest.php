<?php

declare(strict_types=1);

namespace App\Http\Requests\Portal;

use App\Models\Institucion;
use App\Policies\PortalPolicy;
use Illuminate\Foundation\Http\FormRequest;

class PortalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');

        return $institution instanceof Institucion
            && app(PortalPolicy::class)->access($this->user(), $institution);
    }

    public function rules(): array
    {
        return [
            'estudiante_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'mes' => ['sometimes', 'nullable', 'integer', 'between:1,12'],
        ];
    }
}
