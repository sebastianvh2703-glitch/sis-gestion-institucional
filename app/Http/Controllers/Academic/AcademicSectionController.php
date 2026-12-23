<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academic;

use App\Http\Requests\Academic\SaveSeccionRequest;
use App\Http\Requests\Academic\AcademicActionRequest;
use App\Http\Resources\Academic\SeccionResource;
use App\Services\Academic\AcademicSectionService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Gate;

class AcademicSectionController extends AcademicController
{
    public function index(Request $request, AcademicSectionService $service): View
    {
        $institution = $this->institution($request);
        Gate::authorize('viewSections', $institution);

        return view('academic.sections.index', $service->listing(
            $institution, $this->activeSede($request), $this->activeSchoolYear($request),
        ) + [
            'resourceBase' => url('/academica/secciones'),
            'canExportSiagieNomina' => Gate::allows('siagie.nomina', $institution),
            'canExportSiagieActa' => Gate::allows('siagie.acta', $institution),
        ]);
    }

    public function store(SaveSeccionRequest $request, AcademicSectionService $service): JsonResponse
    {
        $record = $service->create($this->institution($request), $this->activeSede($request), $this->activeSchoolYear($request), $request->validated());
        return JsonApiResponse::success('Sección creada', 'La sección quedó vinculada al grado y año escolar activos.', SeccionResource::make($record)->resolve($request), 201);
    }

    public function show(Request $request, int $seccion, AcademicSectionService $service): JsonResponse
    {
        $record = $service->find($this->institution($request), $this->activeSede($request), $this->activeSchoolYear($request), $seccion);
        Gate::authorize('view', $record);
        return JsonApiResponse::success('Sección cargada', 'Datos de sección disponibles.', SeccionResource::make($record)->resolve($request));
    }

    public function update(SaveSeccionRequest $request, int $seccion, AcademicSectionService $service): JsonResponse
    {
        $record = $service->update($this->institution($request), $this->activeSede($request), $this->activeSchoolYear($request), $seccion, $request->validated());
        return JsonApiResponse::success('Sección actualizada', 'Los cambios de aula y tutor se guardaron correctamente.', SeccionResource::make($record)->resolve($request));
    }

    public function destroy(AcademicActionRequest $request, int $seccion, AcademicSectionService $service): JsonResponse
    {
        $service->delete($this->institution($request), $this->activeSede($request), $this->activeSchoolYear($request), $seccion);
        return JsonApiResponse::success('Sección eliminada', 'Se eliminó la sección sin asignaciones docentes asociadas.');
    }
}
