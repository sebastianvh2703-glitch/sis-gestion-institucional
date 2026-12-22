<?php

declare(strict_types=1);

namespace App\Http\Requests\Academic;

use App\Http\Requests\Institutional\InstitutionalRequest;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use Illuminate\Support\Facades\Gate;

abstract class AcademicRequest extends InstitutionalRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');

        return parent::authorize()
            && $institution instanceof Institucion
            && Gate::allows('manage', $institution);
    }

    protected function activeSedeId(): ?int
    {
        $sede = $this->attributes->get('active_sede');
        return $sede instanceof Sede ? (int) $sede->id : null;
    }

    protected function activeYearId(): ?int
    {
        $year = $this->attributes->get('active_school_year');
        return $year instanceof AnioEscolar ? (int) $year->id : null;
    }
}
