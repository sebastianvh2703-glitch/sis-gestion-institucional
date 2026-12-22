<?php

declare(strict_types=1);

namespace App\Http\Controllers\Institutional;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institutional\StoreSedeRequest;
use App\Http\Requests\Institutional\UpdateSedeRequest;
use App\Http\Resources\Institutional\SedeResource;
use App\Models\Institucion;
use App\Models\Sede;
use App\Services\Institutional\SedeService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SedeController extends Controller
{
    public function index(Request $request, SedeService $service): View
    {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('viewSedes', $institution);

        $sedes = $institution->sedes()
            ->with('institucion:id,nombre_comercial')
            ->withCount('personal')
            ->orderByDesc('es_principal')
            ->orderBy('nombre')
            ->get();

        return view('institutional.sedes.index', [
            'sedes' => $sedes,
            'capacidadSedes' => $service->capacity($institution),
        ]);
    }

    public function store(StoreSedeRequest $request, SedeService $service): JsonResponse
    {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('manageSedes', $institution);
        $sede = $service->create($institution, $request->validated())->loadCount('personal');

        return JsonApiResponse::success(
            'Sede creada',
            'La sede quedó registrada en la institución.',
            SedeResource::make($sede)->resolve($request),
            201,
        );
    }

    public function show(Request $request, Sede $sede, SedeService $service): JsonResponse
    {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('viewSedes', $institution);
        $sede = $service->find($institution, (int) $sede->id);

        return JsonApiResponse::success(
            'Sede cargada',
            'Datos de la sede disponibles.',
            SedeResource::make($sede)->resolve($request),
        );
    }

    public function update(UpdateSedeRequest $request, Sede $sede, SedeService $service): JsonResponse
    {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('manageSedes', $institution);
        $updated = $service->update($institution, (int) $sede->id, $request->validated());

        return JsonApiResponse::success(
            'Sede actualizada',
            'Los cambios se guardaron correctamente.',
            SedeResource::make($updated)->resolve($request),
        );
    }

    public function destroy(Request $request, Sede $sede, SedeService $service): JsonResponse
    {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('manageSedes', $institution);
        $service->delete($institution, (int) $sede->id);

        return JsonApiResponse::success('Sede archivada', 'La sede se eliminó de la vista activa.');
    }

    private function institutionFromRequest(Request $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');

        return $institution;
    }
}
