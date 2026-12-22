<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use Illuminate\Http\Request;

abstract class AcademicController extends Controller
{
    protected function institution(Request $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');
        abort_unless($request->user()?->es_superadmin || (int) $request->user()?->institucion_id === (int) $institution->id, 403);
        return $institution;
    }

    protected function activeSede(Request $request): Sede
    {
        $sede = $request->attributes->get('active_sede');
        abort_unless($sede instanceof Sede, 422, 'Selecciona una sede activa antes de gestionar la estructura académica.');
        return $sede;
    }

    protected function activeSchoolYear(Request $request): AnioEscolar
    {
        $year = $request->attributes->get('active_school_year');
        abort_unless($year instanceof AnioEscolar, 422, 'Activa un año escolar antes de gestionar secciones o currículo.');
        return $year;
    }
}
