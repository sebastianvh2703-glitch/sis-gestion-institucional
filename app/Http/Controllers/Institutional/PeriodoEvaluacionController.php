<?php

declare(strict_types=1);

namespace App\Http\Controllers\Institutional;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institutional\GeneratePeriodosRequest;
use App\Http\Requests\Institutional\StorePeriodoRequest;
use App\Http\Requests\Institutional\UpdatePeriodoRequest;
use App\Http\Resources\Institutional\PeriodoEvaluacionResource;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\PeriodoEvaluacion;
use App\Services\Institutional\AnioEscolarService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PeriodoEvaluacionController extends Controller
{
    public function index(Request $request, AnioEscolar $anioEscolar, AnioEscolarService $service): JsonResponse
    {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('viewYears', $institution);
        $periods = $service->periods($institution, (int) $anioEscolar->id);

        return JsonApiResponse::success(
            'Períodos cargados',
            'Períodos de evaluación del año seleccionado.',
            PeriodoEvaluacionResource::collection(collect($periods))->resolve($request),
        );
    }

    public function generate(
        GeneratePeriodosRequest $request,
        AnioEscolar $anioEscolar,
        AnioEscolarService $service,
    ): JsonResponse {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('manageYears', $institution);
        $periods = $service->generatePeriods(
            $institution,
            (int) $anioEscolar->id,
            $request->validated('tipo_periodo'),
        );

        return JsonApiResponse::success(
            'Períodos generados',
            'Los períodos se distribuyeron automáticamente dentro del rango escolar.',
            PeriodoEvaluacionResource::collection(collect($periods))->resolve($request),
            201,
        );
    }

    public function store(
        StorePeriodoRequest $request,
        AnioEscolar $anioEscolar,
        AnioEscolarService $service,
    ): JsonResponse {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('manageYears', $institution);
        $period = $service->createPeriod($institution, (int) $anioEscolar->id, $request->validated());

        return JsonApiResponse::success(
            'Período creado',
            'El período quedó registrado como pendiente.',
            PeriodoEvaluacionResource::make($period)->resolve($request),
            201,
        );
    }

    public function update(
        UpdatePeriodoRequest $request,
        PeriodoEvaluacion $periodo,
        AnioEscolarService $service,
    ): JsonResponse {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('manageYears', $institution);
        $period = $service->updatePeriod($institution, (int) $periodo->id, $request->validated());

        return JsonApiResponse::success(
            'Período actualizado',
            'Los datos del período se actualizaron correctamente.',
            PeriodoEvaluacionResource::make($period)->resolve($request),
        );
    }

    public function open(Request $request, PeriodoEvaluacion $periodo, AnioEscolarService $service): JsonResponse
    {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('manageYears', $institution);
        $period = $service->openPeriod($institution, (int) $periodo->id);

        return JsonApiResponse::success(
            'Período abierto',
            'Se habilitó la captura ordinaria de notas para este período.',
            PeriodoEvaluacionResource::make($period)->resolve($request),
        );
    }

    public function close(Request $request, PeriodoEvaluacion $periodo, AnioEscolarService $service): JsonResponse
    {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('manageYears', $institution);
        $period = $service->closePeriod($institution, (int) $periodo->id, $request->user());

        return JsonApiResponse::success(
            'Período cerrado',
            'La edición ordinaria de notas quedó bloqueada para este período.',
            PeriodoEvaluacionResource::make($period)->resolve($request),
        );
    }

    private function institutionFromRequest(Request $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');

        return $institution;
    }
}
