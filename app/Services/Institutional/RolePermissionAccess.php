<?php

declare(strict_types=1);

namespace App\Services\Institutional;

use App\Models\Institucion;
use App\Models\Role;
use App\Models\User;

/** Request-scoped reader for the effective permissions of an institutional user. */
final class RolePermissionAccess
{
    /** @var array<string, array<string, true>> */
    private array $permissionCache = [];

    /** @var array<string, array<string, true>> */
    private array $roleCache = [];

    public function allows(User $user, Institucion $institution, string $permission): bool
    {
        if ($user->es_superadmin) {
            return true;
        }

        if ((int) $user->institucion_id !== (int) $institution->id) {
            return false;
        }

        return isset($this->permissionsFor($user, $institution)[ $permission ]);
    }

    /** @param list<string> $permissions */
    public function allowsAny(User $user, Institucion $institution, array $permissions): bool
    {
        if ($user->es_superadmin) {
            return true;
        }

        if ((int) $user->institucion_id !== (int) $institution->id) {
            return false;
        }

        $granted = $this->permissionsFor($user, $institution);
        foreach ($permissions as $permission) {
            if (isset($granted[$permission])) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $roles */
    public function hasAnyRole(User $user, Institucion $institution, array $roles): bool
    {
        if ($user->es_superadmin) {
            return true;
        }

        if ((int) $user->institucion_id !== (int) $institution->id) {
            return false;
        }

        $key = $user->id.':'.$institution->id;
        if (! isset($this->roleCache[$key])) {
            $this->roleCache[$key] = array_fill_keys(
                $user->roles()->where('roles.institucion_id', $institution->id)->pluck('roles.name')->all(),
                true,
            );
        }

        foreach ($roles as $role) {
            if (isset($this->roleCache[$key][$role])) {
                return true;
            }
        }

        return false;
    }

    public function forgetInstitution(int $institutionId): void
    {
        $prefix = ':'.$institutionId;
        foreach (array_keys($this->permissionCache) as $key) {
            if (str_ends_with($key, $prefix)) {
                unset($this->permissionCache[$key]);
            }
        }
        foreach (array_keys($this->roleCache) as $key) {
            if (str_ends_with($key, $prefix)) {
                unset($this->roleCache[$key]);
            }
        }
    }

    /** @return array<string, true> */
    private function permissionsFor(User $user, Institucion $institution): array
    {
        $cacheKey = $user->id.':'.$institution->id;
        if (isset($this->permissionCache[$cacheKey])) {
            return $this->permissionCache[$cacheKey];
        }

        $roles = $user->roles()
            ->where('roles.institucion_id', $institution->id)
            ->with('permissions:id,name')
            ->get(['roles.id', 'roles.institucion_id']);

        $permissions = [];
        foreach ($roles as $role) {
            foreach ($role->permissions as $permission) {
                $permissions[$permission->name] = true;
            }
        }

        return $this->permissionCache[$cacheKey] = $permissions;
    }
}
