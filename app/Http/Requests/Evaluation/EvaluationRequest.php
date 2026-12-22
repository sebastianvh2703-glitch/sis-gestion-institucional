<?php

declare(strict_types=1);

namespace App\Http\Requests\Evaluation;

use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

abstract class EvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');
        $user = $this->user();

        return $institution instanceof Institucion
            && $user !== null
            && ($user->es_superadmin || (int) $user->institucion_id === (int) $institution->id)
            && Gate::allows('evaluation.view', $institution);
    }

    protected function institution(): ?Institucion
    {
        $institution = $this->attributes->get('institution');
        return $institution instanceof Institucion ? $institution : null;
    }

    protected function activeSede(): ?Sede
    {
        $sede = $this->attributes->get('active_sede');
        return $sede instanceof Sede ? $sede : null;
    }

    protected function activeYear(): ?AnioEscolar
    {
        $year = $this->attributes->get('active_school_year');
        return $year instanceof AnioEscolar ? $year : null;
    }
}
