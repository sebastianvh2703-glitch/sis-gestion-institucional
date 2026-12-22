<?php

declare(strict_types=1);

namespace App\Http\Requests\Social;

use App\Models\Institucion;
use Illuminate\Foundation\Http\FormRequest;

abstract class SocialRequest extends FormRequest
{
    public function authorize(): bool
    {
        $institution = $this->institution();
        $user = $this->user();

        return $institution !== null && $user !== null
            && ($user->es_superadmin || (int) $user->institucion_id === (int) $institution->id);
    }

    protected function institution(): ?Institucion
    {
        $institution = $this->attributes->get('institution');
        return $institution instanceof Institucion ? $institution : null;
    }
}
