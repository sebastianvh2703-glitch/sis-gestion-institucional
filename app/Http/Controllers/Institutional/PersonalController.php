<?php

declare(strict_types=1);

namespace App\Http\Controllers\Institutional;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institutional\StorePersonalRequest;
use App\Http\Requests\Institutional\DeletePersonalRequest;
use App\Http\Requests\Institutional\UpdatePersonalRequest;
use App\Http\Resources\Institutional\PersonalResource;
use App\Models\Institucion;
use App\Models\PersonalInstitucional;
use App\Services\Institutional\PersonalService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PersonalController extends Controller
{
    public function index(Request $request, PersonalService $service): View
    {
        $institution = $this->institution($request);
        Gate::authorize('managePersonal', $institution);
        $listing = $service->listing($institution);

        return view('institutional.personal.index', $listing + [
            'resourceBase' => url('/administracion/personal'),
        ]);
    }

    public function store(StorePersonalRequest $request, PersonalService $service): JsonResponse
    {
        $institution = $this->institution($request);
        $personal = $service->create($institution, $request->validated());

        return JsonApiResponse::success(
            'Colaborador registrado',
            'La cuenta, ficha laboral y rol se guardaron en una sola operación.',
            PersonalResource::make($personal)->resolve($request),
            201,
        );
    }

    public function show(Request $request, int $personal, PersonalService $service): JsonResponse
    {
        $record = $service->find($this->institution($request), $personal);
        Gate::authorize('access', $record);

        return JsonApiResponse::success(
            'Ficha laboral cargada',
            'Datos del colaborador disponibles.',
            PersonalResource::make($record)->resolve($request),
        );
    }

    public function update(UpdatePersonalRequest $request, PersonalInstitucional $personal, PersonalService $service): JsonResponse
    {
        Gate::authorize('access', $personal);
        $record = $service->update($this->institution($request), (int) $personal->id, $request->validated(), (int) $request->user()->id);

        return JsonApiResponse::success(
            'Colaborador actualizado',
            'Los datos de la cuenta y la ficha laboral se actualizaron correctamente.',
            PersonalResource::make($record)->resolve($request),
        );
    }

    public function destroy(DeletePersonalRequest $request, int $personal, PersonalService $service): JsonResponse
    {
        Gate::authorize('managePersonal', $this->institution($request));
        $service->delete($this->institution($request), $personal, (int) $request->user()->id);

        return JsonApiResponse::success('Colaborador archivado', 'La ficha y la cuenta quedaron fuera de uso.');
    }

    private function institution(Request $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');

        return $institution;
    }
}
