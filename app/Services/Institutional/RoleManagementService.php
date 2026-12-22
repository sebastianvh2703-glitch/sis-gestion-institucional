<?php

declare(strict_types=1);

namespace App\Services\Institutional;

use App\Models\Institucion;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use App\Services\Institutional\RolePermissionAccess;

class RoleManagementService
{
    public function __construct(private readonly RolePermissionAccess $permissionAccess) {}

    /** @return array{roles: \Illuminate\Support\Collection, groups: array<string, array{label: string, permissions: array<string, string}>}, permissions: \Illuminate\Support\Collection} */
    public function listing(Institucion $institution): array
    {
        $permissions = Permission::query()->where('guard_name', 'web')
            ->whereIn('name', RolePermissionCatalog::names())->orderBy('name')->get();

        return [
            'roles' => $institution->roles()->where('guard_name', 'web')->where('name', '!=', 'superadmin_saas')
                ->with('permissions:id,name')->orderBy('name')->get(),
            'groups' => RolePermissionCatalog::groups(),
            'permissions' => $permissions,
        ];
    }

    /** @param list<int> $permissionIds */
    public function sync(Institucion $institution, int $roleId, array $permissionIds): Role
    {
        return DB::transaction(function () use ($institution, $roleId, $permissionIds): Role {
            $role = $institution->roles()->where('name', '!=', 'superadmin_saas')->lockForUpdate()->findOrFail($roleId);
            $allowed = Permission::query()->where('guard_name', 'web')
                ->whereIn('name', RolePermissionCatalog::names())
                ->whereIn('id', $permissionIds)->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $role->permissions()->sync($allowed);
            $this->permissionAccess->forgetInstitution((int) $institution->id);

            return $role->load('permissions:id,name');
        });
    }
}
