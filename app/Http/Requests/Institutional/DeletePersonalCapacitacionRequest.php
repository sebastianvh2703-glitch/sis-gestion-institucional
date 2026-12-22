<?php

declare(strict_types=1);

namespace App\Http\Requests\Institutional;

use Illuminate\Support\Facades\Gate;

class DeletePersonalCapacitacionRequest extends InstitutionalRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');

        return parent::authorize() && $institution !== null && Gate::allows('managePersonal', $institution);
    }

    public function rules(): array
    {
        return [];
    }
}
