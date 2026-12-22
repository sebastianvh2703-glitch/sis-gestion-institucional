<?php

declare(strict_types=1);

namespace App\Http\Controllers\Institutional;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institutional\SyncRolePermissionsRequest;
use App\Http\Resources\Institutional\RoleResource;
use App\Models\Institucion;
use App\Models\Role;
use App\Services\Institutional\RoleManagementService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoleManagementController extends Controller
{
    public function index(Request $request, RoleManagementService $service): View
    {
        $institution = $this->institution($request);
        Gate::authorize('manageRoles', $institution);

        return view('institutional.roles.index', $service->listing($institution) + [
            'resourceBase' => url('/institucional/roles'),
        ]);
    }

    public function show(Request $request, int $role, RoleManagementService $service): JsonResponse
    {
        Gate::authorize('manageRoles', $this->institution($request));
        $listing = $service->listing($this->institution($request));
        $record = $listing['roles']->firstWhere('id', $role);
        abort_if($record === null, 404);

        return JsonApiResponse::success('Rol cargado', 'Los permisos institucionales están disponibles.', [
            'role' => RoleResource::make($record)->resolve($request),
            'groups' => $listing['groups'],
            'permissions' => $listing['permissions']->map(fn ($permission): array => [
                'id' => $permission->id,
                'name' => $permission->name,
            ])->values(),
        ]);
    }

    public function sync(SyncRolePermissionsRequest $request, Role $role, RoleManagementService $service): JsonResponse
    {
        $record = $service->sync($this->institution($request), (int) $role->id, $request->validated('permission_ids'));

        return JsonApiResponse::success(
            'Permisos actualizados',
            'Los cambios aplican únicamente a este rol dentro de la institución activa.',
            RoleResource::make($record)->resolve($request),
        );
    }

    private function institution(Request $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');

        return $institution;
    }
}
