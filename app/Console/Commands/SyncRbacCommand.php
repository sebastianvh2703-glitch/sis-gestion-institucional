<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Institucion;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Institutional\RolePermissionCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class SyncRbacCommand extends Command
{
    protected $signature = 'aulacore:sync-rbac {--institution=} {--dry-run} {--mode=additive}';

    protected $description = 'Agrega permisos faltantes del catálogo RBAC a los roles base institucionales.';

    public function handle(): int
    {
        if ($this->option('mode') !== 'additive') {
            $this->error('Modo no soportado. Usa --mode=additive para conservar los permisos personalizados.');

            return self::FAILURE;
        }

        $institutionId = $this->institutionId();
        if ($institutionId === false) {
            return self::FAILURE;
        }

        $defaults = RolePermissionCatalog::defaultsByRole();
        $catalogNames = RolePermissionCatalog::names();
        $permissionNames = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $catalogNames)
            ->pluck('name')
            ->all();
        $missingPermissions = array_values(array_diff($catalogNames, $permissionNames));

        $roles = Role::query()
            ->whereNotNull('institucion_id')
            ->whereIn('name', array_keys($defaults))
            ->when($institutionId !== null, fn ($query) => $query->where('institucion_id', $institutionId))
            ->with('permissions:id,name,guard_name')
            ->orderBy('institucion_id')
            ->orderBy('id')
            ->get();

        $missingAssignments = [];
        foreach ($roles as $role) {
            $missing = array_values(array_diff(
                $defaults[$role->name],
                $role->permissions->pluck('name')->all(),
            ));

            if ($missing !== []) {
                $missingAssignments[] = [
                    'role_id' => (int) $role->id,
                    'institution_id' => (int) $role->institucion_id,
                    'role_name' => $role->name,
                    'permissions' => $missing,
                ];
            }
        }

        if ($this->option('dry-run')) {
            $this->line('DRY RUN — sin cambios en la base de datos.');
            $this->line('Permisos de catálogo a crear: '.count($missingPermissions).($missingPermissions === [] ? '' : ' ('.implode(', ', $missingPermissions).')'));
            $this->line('Asignaciones a agregar: '.array_sum(array_map(static fn (array $item): int => count($item['permissions']), $missingAssignments)));
            foreach ($missingAssignments as $assignment) {
                $this->line(sprintf(
                    'Institución %d · rol %s (#%d): %s',
                    $assignment['institution_id'],
                    $assignment['role_name'],
                    $assignment['role_id'],
                    implode(', ', $assignment['permissions']),
                ));
            }

            return self::SUCCESS;
        }

        DB::transaction(function () use ($catalogNames, $defaults, $institutionId): void {
            foreach ($catalogNames as $name) {
                Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            }

            $permissionIds = Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', $catalogNames)
                ->pluck('id', 'name');

            $roles = Role::query()
                ->whereNotNull('institucion_id')
                ->whereIn('name', array_keys($defaults))
                ->when($institutionId !== null, fn ($query) => $query->where('institucion_id', $institutionId))
                ->orderBy('id')
                ->get();

            foreach ($roles as $role) {
                $ids = array_map(
                    static fn (string $name): int => (int) $permissionIds[$name],
                    $defaults[$role->name],
                );
                $role->permissions()->syncWithoutDetaching($ids);
            }
        });

        $this->info(sprintf(
            'RBAC sincronizado en modo aditivo: %d permiso(s) de catálogo creados y %d asignación(es) faltantes agregadas en %d rol(es).',
            count($missingPermissions),
            array_sum(array_map(static fn (array $item): int => count($item['permissions']), $missingAssignments)),
            count($missingAssignments),
        ));

        return self::SUCCESS;
    }

    private function institutionId(): int|null|false
    {
        $value = $this->option('institution');
        if ($value === null || $value === '') {
            return null;
        }

        if (! ctype_digit((string) $value) || (int) $value < 1) {
            $this->error('El valor de --institution debe ser el ID numérico de una institución.');

            return false;
        }

        $id = (int) $value;
        if (! Institucion::query()->whereKey($id)->exists()) {
            $this->error("No existe la institución #{$id}.");

            return false;
        }

        return $id;
    }
}
