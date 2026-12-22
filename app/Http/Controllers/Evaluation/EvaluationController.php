<?php

declare(strict_types=1);

namespace App\Http\Controllers\Evaluation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evaluation\SaveAttendanceRequest;
use App\Http\Requests\Evaluation\EvaluationActionRequest;
use App\Http\Requests\Evaluation\ListEvaluationAssignmentsRequest;
use App\Http\Requests\Evaluation\LoadAttendanceRosterRequest;
use App\Http\Requests\Evaluation\LoadGradeMatrixRequest;
use App\Http\Requests\Evaluation\SaveEvaluationCriterionRequest;
use App\Http\Requests\Evaluation\SaveGradeMatrixRequest;
use App\Http\Resources\Evaluation\AttendanceRosterResource;
use App\Http\Resources\Evaluation\EvaluationCriterionResource;
use App\Http\Resources\Evaluation\GradeMatrixResource;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use App\Services\Evaluation\EvaluationService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EvaluationController extends Controller
{
    public function criteria(Request $request, EvaluationService $service): View
    {
        $listing = $service->criteriaListing($this->institution($request), $this->sede($request), $this->year($request));
        return view('academic.evaluation.criteria', $listing + ['resourceBase' => url('/academica/evaluacion/criterios')]);
    }

    public function storeCriterion(SaveEvaluationCriterionRequest $request, EvaluationService $service): JsonResponse
    {
        $criterion = $service->saveCriterion(
            $this->institution($request), $this->sede($request), $this->year($request), $request->validated(),
        );
        return JsonApiResponse::success('Criterio creado', 'La ponderación quedó asociada a la competencia y al periodo.', EvaluationCriterionResource::make($criterion)->resolve($request), 201);
    }

    public function updateCriterion(SaveEvaluationCriterionRequest $request, int $criterio, EvaluationService $service): JsonResponse
    {
        $criterion = $service->saveCriterion(
            $this->institution($request), $this->sede($request), $this->year($request), $request->validated(), $criterio,
        );
        return JsonApiResponse::success('Criterio actualizado', 'Se guardaron los cambios de evaluación.', EvaluationCriterionResource::make($criterion)->resolve($request));
    }

    public function destroyCriterion(EvaluationActionRequest $request, int $criterio, EvaluationService $service): JsonResponse
    {
        $service->deleteCriterion($this->institution($request), $this->sede($request), $this->year($request), $criterio);
        return JsonApiResponse::success('Criterio eliminado', 'El criterio se eliminó porque todavía no tiene calificaciones registradas.');
    }

    public function grades(Request $request, EvaluationService $service): View
    {
        $setup = $service->gradeSetup($this->institution($request), $this->sede($request), $this->year($request));
        return view('academic.evaluation.grades', $setup + ['assignmentsUrl' => route('academic.grades.assignments'), 'matrixUrl' => route('academic.grades.matrix'), 'saveUrl' => route('academic.grades.save')]);
    }

    public function assignments(ListEvaluationAssignmentsRequest $request, EvaluationService $service): JsonResponse
    {
        $assignments = $service->assignmentsForSection(
            $this->institution($request), $this->sede($request), $this->year($request), $request->user(), (int) $request->validated('seccion_id'),
        );
        return JsonApiResponse::success('Cursos disponibles', 'Asignaciones vigentes de la sección.', ['items' => $assignments]);
    }

    public function matrix(LoadGradeMatrixRequest $request, EvaluationService $service): JsonResponse
    {
        $data = $request->validated();
        $matrix = $service->gradeMatrix(
            $this->institution($request), $this->sede($request), $this->year($request), $request->user(),
            (int) $data['periodo_id'], (int) $data['asignacion_docente_id'],
        );
        return JsonApiResponse::success('Grilla lista', 'Calificaciones y conclusiones del periodo.', GradeMatrixResource::make($matrix)->resolve($request));
    }

    public function saveGrades(SaveGradeMatrixRequest $request, EvaluationService $service): JsonResponse
    {
        $result = $service->saveGrades(
            $this->institution($request), $this->sede($request), $this->year($request), $request->user(), $request->validated(),
        );
        return JsonApiResponse::success(
            'Calificaciones guardadas',
            $result['extemporaneous'] ? 'Los cambios se guardaron como extemporáneos y los consolidados por competencia se actualizaron.' : 'Los cambios y consolidados por competencia se guardaron correctamente.',
            $result,
        );
    }

    public function attendance(Request $request, EvaluationService $service): View
    {
        $setup = $service->attendanceSetup($this->institution($request), $this->sede($request), $this->year($request), $request->user());
        return view('academic.evaluation.attendance', $setup + [
            'assignmentsUrl' => route('academic.grades.assignments'),
            'rosterUrl' => route('academic.attendance.roster'),
            'saveUrl' => route('academic.attendance.save'),
        ]);
    }

    public function attendanceRoster(LoadAttendanceRosterRequest $request, EvaluationService $service): JsonResponse
    {
        $data = $request->validated();
        $roster = $service->attendanceRoster(
            $this->institution($request), $this->sede($request), $this->year($request), $request->user(),
            $data['fecha'], (int) $data['seccion_id'], isset($data['asignacion_docente_id']) ? (int) $data['asignacion_docente_id'] : null,
        );
        return JsonApiResponse::success('Lista cargada', 'Estudiantes matriculados en la sección.', AttendanceRosterResource::make($roster)->resolve($request));
    }

    public function saveAttendance(SaveAttendanceRequest $request, EvaluationService $service): JsonResponse
    {
        $saved = $service->saveAttendance($this->institution($request), $this->sede($request), $this->year($request), $request->user(), $request->validated());
        return JsonApiResponse::success('Asistencia guardada', 'Se registró la asistencia diaria de la sección.', ['estudiantes' => $saved]);
    }

    private function institution(Request $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');
        return $institution;
    }

    private function sede(Request $request): Sede
    {
        $sede = $request->attributes->get('active_sede');
        abort_unless($sede instanceof Sede, 422, 'Selecciona una sede activa.');
        return $sede;
    }

    private function year(Request $request): AnioEscolar
    {
        $year = $request->attributes->get('active_school_year');
        abort_unless($year instanceof AnioEscolar, 422, 'Activa un año escolar para continuar.');
        return $year;
    }
}
