<?php

declare(strict_types=1);

namespace App\Http\Controllers\Institutional;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institutional\UpdateInstitutionConfigurationRequest;
use App\Http\Resources\InstitutionResource;
use App\Models\Institucion;
use App\Services\Institutional\InstitutionConfigurationService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InstitutionConfigurationController extends Controller
{
    public function index(Request $request, InstitutionConfigurationService $service): View
    {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('viewConfiguration', $institution);

        return view('institutional.configuration', [
            'institucion' => $institution,
            'marcaBlanca' => $service->whiteLabelEnabled($institution, (bool) $request->user()?->es_superadmin),
        ]);
    }

    public function update(
        UpdateInstitutionConfigurationRequest $request,
        InstitutionConfigurationService $service,
    ): JsonResponse {
        $institution = $this->institutionFromRequest($request);
        Gate::authorize('editConfiguration', $institution);

        $updated = $service->update(
            $institution,
            $request->validated(),
            $request->file('logo'),
            (bool) $request->user()?->es_superadmin,
        );

        return JsonApiResponse::success(
            'Configuración guardada',
            'Los datos institucionales se actualizaron correctamente.',
            InstitutionResource::make($updated)->resolve($request),
        );
    }

    private function institutionFromRequest(Request $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');

        return $institution;
    }
}
