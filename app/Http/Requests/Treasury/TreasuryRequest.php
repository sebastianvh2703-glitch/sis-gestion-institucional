<?php

declare(strict_types=1);

namespace App\Http\Requests\Treasury;

use App\Models\Institucion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class TreasuryRequest extends FormRequest
{
    public function rules(): array
    {
        return [];
    }

    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');
        $user = $this->user();

        return $institution instanceof Institucion
            && $user !== null
            && ($user->es_superadmin || (int) $user->institucion_id === (int) $institution->id)
            && Gate::allows('treasury.view', $institution);
    }

    protected function institution(): ?Institucion
    {
        $institution = $this->attributes->get('institution');
        return $institution instanceof Institucion ? $institution : null;
    }
}
