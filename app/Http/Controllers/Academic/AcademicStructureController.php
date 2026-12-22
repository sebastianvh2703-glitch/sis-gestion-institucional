<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academic;

use App\Http\Requests\Academic\SaveGradoRequest;
use App\Http\Requests\Academic\SaveNivelRequest;
use App\Http\Requests\Academic\AcademicActionRequest;
use App\Http\Resources\Academic\GradoResource;
use App\Http\Resources\Academic\NivelResource;
use App\Services\Academic\AcademicStructureService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Gate;

class AcademicStructureController extends AcademicController
{
    public function index(Request $request, AcademicStructureService $service): View
    {
        Gate::authorize('viewStructure', $this->institution($request));
        return view('academic.structure.index', [
            'niveles' => $service->levels($this->institution($request), $this->activeSede($request)),
            'resourceBase' => url('/academica'),
        ]);
    }

    public function storeLevel(SaveNivelRequest $request, AcademicStructureService $service): JsonResponse
    {
        $record = $service->createLevel($this->institution($request), $this->activeSede($request), $request->validated());
        return JsonApiResponse::success('Nivel creado', 'El nivel educativo quedó registrado para la sede activa.', NivelResource::make($record)->resolve($request), 201);
    }

    public function showLevel(Request $request, int $nivel, AcademicStructureService $service): JsonResponse
    {
        $record = $service->findLevel($this->institution($request), $this->activeSede($request), $nivel);
        Gate::authorize('view', $record);
        return JsonApiResponse::success('Nivel cargado', 'Datos de nivel y grados disponibles.', NivelResource::make($record)->resolve($request));
    }

    public function updateLevel(SaveNivelRequest $request, int $nivel, AcademicStructureService $service): JsonResponse
    {
        $record = $service->updateLevel($this->institution($request), $this->activeSede($request), $nivel, $request->validated());
        return JsonApiResponse::success('Nivel actualizado', 'Los cambios del nivel se guardaron correctamente.', NivelResource::make($record)->resolve($request));
    }

    public function destroyLevel(AcademicActionRequest $request, int $nivel, AcademicStructureService $service): JsonResponse
    {
        $service->deleteLevel($this->institution($request), $this->activeSede($request), $nivel);
        return JsonApiResponse::success('Nivel eliminado', 'Se eliminó el nivel sin registros académicos asociados.');
    }

    public function storeGrade(SaveGradoRequest $request, int $nivel, AcademicStructureService $service): JsonResponse
    {
        $record = $service->createGrade($this->institution($request), $this->activeSede($request), $nivel, $request->validated());
        return JsonApiResponse::success('Grado creado', 'El grado quedó asociado al nivel.', GradoResource::make($record)->resolve($request), 201);
    }

    public function showGrade(Request $request, int $grado, AcademicStructureService $service): JsonResponse
    {
        $record = $service->findGrade($this->institution($request), $this->activeSede($request), $grado);
        Gate::authorize('view', $record);
        return JsonApiResponse::success('Grado cargado', 'Datos del grado disponibles.', GradoResource::make($record)->resolve($request));
    }

    public function updateGrade(SaveGradoRequest $request, int $nivel, int $grado, AcademicStructureService $service): JsonResponse
    {
        $record = $service->updateGrade($this->institution($request), $this->activeSede($request), $nivel, $grado, $request->validated());
        return JsonApiResponse::success('Grado actualizado', 'Los cambios del grado se guardaron correctamente.', GradoResource::make($record)->resolve($request));
    }

    public function destroyGrade(AcademicActionRequest $request, int $nivel, int $grado, AcademicStructureService $service): JsonResponse
    {
        $record = $service->findGrade($this->institution($request), $this->activeSede($request), $grado);
        abort_unless((int) $record->nivel_id === $nivel, 404);
        $service->deleteGrade($this->institution($request), $this->activeSede($request), $grado);
        return JsonApiResponse::success('Grado eliminado', 'Se eliminó el grado sin secciones ni mallas asociadas.');
    }
}
