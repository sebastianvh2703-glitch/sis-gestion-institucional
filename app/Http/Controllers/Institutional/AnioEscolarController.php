<?php

declare(strict_types=1);

namespace App\Http\Controllers\Institutional;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institutional\StoreAnioEscolarRequest;
use App\Http\Requests\Institutional\UpdateAnioEscolarRequest;
use App\Http\Resources\Institutional\AnioEscolarResource;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Services\Institutional\AnioEscolarService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AnioEscolarController extends Controller
{
    public function index(Request $request): View
    {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('viewYears', $institution);

        $anios = $institution->aniosEscolares()
            ->withCount('periodos')
            ->orderByDesc('anio')
            ->get();

        return view('institutional.anios-escolares.index', ['aniosEscolares' => $anios]);
    }

    public function store(StoreAnioEscolarRequest $request, AnioEscolarService $service): JsonResponse
    {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('manageYears', $institution);
        $year = $service->create($institution, $request->validated())->loadCount('periodos');

        return JsonApiResponse::success(
            'Año escolar creado',
            'El año quedó en estado de planificación.',
            AnioEscolarResource::make($year)->resolve($request),
            201,
        );
    }

    public function update(
        UpdateAnioEscolarRequest $request,
        AnioEscolar $anioEscolar,
        AnioEscolarService $service,
    ): JsonResponse {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('manageYears', $institution);
        $year = $service->update($institution, (int) $anioEscolar->id, $request->validated());

        return JsonApiResponse::success(
            'Año escolar actualizado',
            'Los datos del año escolar se actualizaron correctamente.',
            AnioEscolarResource::make($year)->resolve($request),
        );
    }

    public function activate(Request $request, AnioEscolar $anioEscolar, AnioEscolarService $service): JsonResponse
    {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('manageYears', $institution);
        $year = $service->activate($institution, (int) $anioEscolar->id);

        return JsonApiResponse::success(
            'Año escolar activado',
            "{$year->nombre} es ahora el año escolar activo.",
            AnioEscolarResource::make($year)->resolve($request),
        );
    }

    public function close(Request $request, AnioEscolar $anioEscolar, AnioEscolarService $service): JsonResponse
    {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('manageYears', $institution);
        $year = $service->close($institution, (int) $anioEscolar->id, $request->user());

        return JsonApiResponse::success(
            'Año escolar cerrado',
            'El año y sus períodos están cerrados; la edición ordinaria de notas queda bloqueada.',
            AnioEscolarResource::make($year)->resolve($request),
        );
    }

    private function institutionFromRequest(Request $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');

        return $institution;
    }
}
