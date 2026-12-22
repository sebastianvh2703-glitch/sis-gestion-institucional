<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academic;

use App\Http\Requests\Academic\AcademicActionRequest;
use App\Http\Requests\Academic\SaveAreaRequest;
use App\Http\Requests\Academic\SaveAsignacionRequest;
use App\Http\Requests\Academic\SaveCompetenciaRequest;
use App\Http\Requests\Academic\SaveMallaRequest;
use App\Http\Resources\Academic\AreaResource;
use App\Http\Resources\Academic\AsignacionDocenteResource;
use App\Http\Resources\Academic\CompetenciaResource;
use App\Http\Resources\Academic\MallaCurricularResource;
use App\Services\Academic\AcademicAssignmentService;
use App\Services\Academic\AcademicCurriculumService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Gate;

class AcademicCurriculumController extends AcademicController
{
    public function index(Request $request, AcademicCurriculumService $curriculum, AcademicAssignmentService $assignments): View
    {
        $institution = $this->institution($request);
        Gate::authorize('viewCurriculum', $institution);
        $sede = $this->activeSede($request);
        $year = $this->activeSchoolYear($request);

        return view('academic.curriculum.index', $curriculum->listing($institution, $sede, $year) + $assignments->listing($institution, $sede, $year) + [
            'resourceBase' => url('/academica'),
        ]);
    }

    public function showArea(Request $request, int $area, AcademicCurriculumService $service): JsonResponse
    {
        $record = $service->findArea($this->institution($request), $this->activeSede($request), $area);
        Gate::authorize('view', $record);
        return JsonApiResponse::success('Área cargada', 'Área y competencias disponibles.', AreaResource::make($record)->resolve($request));
    }

    public function storeArea(SaveAreaRequest $request, AcademicCurriculumService $service): JsonResponse
    {
        $record = $service->createArea($this->institution($request), $this->activeSede($request), $request->validated());
        return JsonApiResponse::success('Área creada', 'El área curricular quedó asociada al nivel seleccionado.', AreaResource::make($record)->resolve($request), 201);
    }

    public function updateArea(SaveAreaRequest $request, int $area, AcademicCurriculumService $service): JsonResponse
    {
        $record = $service->updateArea($this->institution($request), $this->activeSede($request), $area, $request->validated());
        return JsonApiResponse::success('Área actualizada', 'Se guardaron los cambios del área curricular.', AreaResource::make($record)->resolve($request));
    }

    public function destroyArea(AcademicActionRequest $request, int $area, AcademicCurriculumService $service): JsonResponse
    {
        $service->deleteArea($this->institution($request), $this->activeSede($request), $area);
        return JsonApiResponse::success('Área eliminada', 'Se eliminó el área sin competencias ni mallas vinculadas.');
    }

    public function showCompetencia(Request $request, int $competencia, AcademicCurriculumService $service): JsonResponse
    {
        $record = $service->findCompetencia($this->institution($request), $this->activeSede($request), $competencia);
        Gate::authorize('view', $record);
        return JsonApiResponse::success('Competencia cargada', 'Datos de competencia disponibles.', CompetenciaResource::make($record)->resolve($request));
    }

    public function storeCompetencia(SaveCompetenciaRequest $request, AcademicCurriculumService $service): JsonResponse
    {
        $record = $service->createCompetencia($this->institution($request), $this->activeSede($request), $request->validated());
        return JsonApiResponse::success('Competencia creada', 'La competencia quedó asociada al área curricular.', CompetenciaResource::make($record)->resolve($request), 201);
    }

    public function updateCompetencia(SaveCompetenciaRequest $request, int $competencia, AcademicCurriculumService $service): JsonResponse
    {
        $record = $service->updateCompetencia($this->institution($request), $this->activeSede($request), $competencia, $request->validated());
        return JsonApiResponse::success('Competencia actualizada', 'Se guardaron los cambios de la competencia.', CompetenciaResource::make($record)->resolve($request));
    }

    public function destroyCompetencia(AcademicActionRequest $request, int $competencia, AcademicCurriculumService $service): JsonResponse
    {
        $service->deleteCompetencia($this->institution($request), $this->activeSede($request), $competencia);
        return JsonApiResponse::success('Competencia eliminada', 'Se eliminó la competencia sin criterios de evaluación asociados.');
    }

    public function storeMesh(SaveMallaRequest $request, AcademicCurriculumService $service): JsonResponse
    {
        $record = $service->createMesh($this->institution($request), $this->activeSede($request), $this->activeSchoolYear($request), $request->validated());
        return JsonApiResponse::success('Curso agregado a la malla', 'Se guardaron horas, ponderación y regla de promedio.', MallaCurricularResource::make($record)->resolve($request), 201);
    }

    public function showMesh(Request $request, int $malla, AcademicCurriculumService $service): JsonResponse
    {
        $record = $service->findMesh($this->institution($request), $this->activeSede($request), $this->activeSchoolYear($request), $malla);
        Gate::authorize('view', $record);
        return JsonApiResponse::success('Curso de malla cargado', 'Configuración curricular disponible.', MallaCurricularResource::make($record)->resolve($request));
    }

    public function updateMesh(SaveMallaRequest $request, int $malla, AcademicCurriculumService $service): JsonResponse
    {
        $record = $service->updateMesh($this->institution($request), $this->activeSede($request), $this->activeSchoolYear($request), $malla, $request->validated());
        return JsonApiResponse::success('Malla actualizada', 'Los cambios del curso se guardaron correctamente.', MallaCurricularResource::make($record)->resolve($request));
    }

    public function destroyMesh(AcademicActionRequest $request, int $malla, AcademicCurriculumService $service): JsonResponse
    {
        $service->deleteMesh($this->institution($request), $this->activeSede($request), $this->activeSchoolYear($request), $malla);
        return JsonApiResponse::success('Curso retirado', 'Se eliminó el curso sin criterios ni asignaciones docentes asociados.');
    }

    public function assignments(Request $request, AcademicAssignmentService $service): JsonResponse
    {
        Gate::authorize('viewCurriculum', $this->institution($request));
        $listing = $service->listing($this->institution($request), $this->activeSede($request), $this->activeSchoolYear($request));
        return JsonApiResponse::success('Asignaciones cargadas', 'Cuadro de horas del año escolar activo.', [
            'items' => AsignacionDocenteResource::collection($listing['assignments'])->resolve($request),
        ]);
    }

    public function showAssignment(Request $request, int $asignacion, AcademicAssignmentService $service): JsonResponse
    {
        $record = $service->find($this->institution($request), $this->activeSede($request), $this->activeSchoolYear($request), $asignacion);
        Gate::authorize('view', $record);
        return JsonApiResponse::success('Asignación cargada', 'Datos de docente y curso disponibles.', AsignacionDocenteResource::make($record)->resolve($request));
    }

    public function storeAssignment(SaveAsignacionRequest $request, AcademicAssignmentService $service): JsonResponse
    {
        $record = $service->create($this->institution($request), $this->activeSede($request), $this->activeSchoolYear($request), $request->validated());
        return JsonApiResponse::success('Docente asignado', 'La asignación se añadió al cuadro de horas.', AsignacionDocenteResource::make($record)->resolve($request), 201);
    }

    public function updateAssignment(SaveAsignacionRequest $request, int $asignacion, AcademicAssignmentService $service): JsonResponse
    {
        $record = $service->update($this->institution($request), $this->activeSede($request), $this->activeSchoolYear($request), $asignacion, $request->validated());
        return JsonApiResponse::success('Asignación actualizada', 'Se guardaron los cambios del docente asignado.', AsignacionDocenteResource::make($record)->resolve($request));
    }

    public function destroyAssignment(AcademicActionRequest $request, int $asignacion, AcademicAssignmentService $service): JsonResponse
    {
        $service->delete($this->institution($request), $this->activeSede($request), $this->activeSchoolYear($request), $asignacion);
        return JsonApiResponse::success('Asignación eliminada', 'Se retiró la asignación docente sin horarios asociados.');
    }
}
