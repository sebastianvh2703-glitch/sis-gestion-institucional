<?php

declare(strict_types=1);

namespace App\Http\Requests\Enrollment;

use App\Http\Requests\Institutional\InstitutionalRequest;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use Illuminate\Support\Facades\Gate;

abstract class EnrollmentRequest extends InstitutionalRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');

        return parent::authorize()
            && $institution instanceof Institucion
            && Gate::allows('manageEnrollments', $institution);
    }

    protected function institutionalId(): ?int
    {
        $institution = $this->attributes->get('institution');
        return $institution instanceof Institucion ? (int) $institution->id : null;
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
