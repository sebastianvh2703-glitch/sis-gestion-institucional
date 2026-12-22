<?php

declare(strict_types=1);

namespace App\Http\Controllers\Institutional;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institutional\StorePersonalCapacitacionRequest;
use App\Http\Requests\Institutional\DeletePersonalCapacitacionRequest;
use App\Http\Resources\Institutional\PersonalCapacitacionResource;
use App\Models\Institucion;
use App\Services\Institutional\PersonalCapacitacionService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PersonalCapacitacionController extends Controller
{
    public function index(Request $request, int $personal, PersonalCapacitacionService $service): JsonResponse
    {
        Gate::authorize('managePersonal', $this->institution($request));
        $training = $service->list($this->institution($request), $personal);

        return JsonApiResponse::success('Capacitaciones cargadas', 'Historial formativo del colaborador.', [
            'items' => PersonalCapacitacionResource::collection(collect($training))->resolve($request),
        ]);
    }

    public function store(StorePersonalCapacitacionRequest $request, int $personal, PersonalCapacitacionService $service): JsonResponse
    {
        $record = $service->create($this->institution($request), $personal, $request->validated());

        return JsonApiResponse::success(
            'Capacitación registrada',
            'La capacitación quedó asociada a la ficha laboral.',
            PersonalCapacitacionResource::make($record)->resolve($request),
            201,
        );
    }

    public function destroy(DeletePersonalCapacitacionRequest $request, int $personal, int $capacitacion, PersonalCapacitacionService $service): JsonResponse
    {
        Gate::authorize('managePersonal', $this->institution($request));
        $service->delete($this->institution($request), $personal, $capacitacion);

        return JsonApiResponse::success('Capacitación eliminada', 'Se eliminó el registro y su certificado almacenado.');
    }

    public function download(Request $request, int $personal, int $capacitacion, PersonalCapacitacionService $service): BinaryFileResponse
    {
        Gate::authorize('managePersonal', $this->institution($request));
        $record = $service->certificate($this->institution($request), $personal, $capacitacion);
        abort_unless($record->archivo_certificado_path !== null && Storage::disk('local')->exists($record->archivo_certificado_path), 404);

        return response()->download(
            Storage::disk('local')->path($record->archivo_certificado_path),
            basename($record->archivo_certificado_path),
        );
    }

    private function institution(Request $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');

        return $institution;
    }
}
