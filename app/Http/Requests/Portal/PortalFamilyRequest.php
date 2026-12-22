<?php

declare(strict_types=1);

namespace App\Http\Requests\Portal;

use App\Models\Institucion;
use App\Policies\PortalPolicy;

class PortalFamilyRequest extends PortalRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');

        return $institution instanceof Institucion
            && app(PortalPolicy::class)->roleFor($this->user(), $institution) === 'padre_apoderado';
    }
}
