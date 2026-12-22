<?php

declare(strict_types=1);

namespace App\Services\Institutional;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\Institucion;
use App\Models\PersonalInstitucional;
use App\Models\Role;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PersonalService
{
    /** @return array{personal: \Illuminate\Support\Collection, sedes: \Illuminate\Support\Collection, roles: \Illuminate\Support\Collection} */
    public function listing(Institucion $institution, array $filters = []): array
    {
        $query = PersonalInstitucional::query()
            ->with([
                'user.roles' => fn ($roles) => $roles->where('institucion_id', $institution->id),
                'sede:id,institucion_id,nombre,es_principal',
            ])
            ->whereHas('sede', fn ($sede) => $sede->where('institucion_id', $institution->id));

        if (! empty($filters['sede_id'])) {
            $query->where('sede_id', (int) $filters['sede_id']);
        }
        if (! empty($filters['role_id'])) {
            $query->whereHas('user.roles', fn ($roles) => $roles
                ->where('roles.institucion_id', $institution->id)
                ->where('roles.id', (int) $filters['role_id']));
        }
        if (in_array($filters['estado_laboral'] ?? null, ['activo', 'licencia', 'cesado'], true)) {
            $query->where('estado_laboral', $filters['estado_laboral']);
        }

        return [
            'personal' => $query->orderBy('codigo_empleado')->get(),
            'sedes' => $institution->sedes()->where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
            'roles' => $institution->roles()->where('guard_name', 'web')->where('name', '!=', 'superadmin_saas')->orderBy('name')->get(['id', 'name']),
        ];
    }

    public function find(Institucion $institution, int $personalId): PersonalInstitucional
    {
        return PersonalInstitucional::query()
            ->with([
                'user.roles' => fn ($roles) => $roles->where('institucion_id', $institution->id),
                'sede:id,institucion_id,nombre,es_principal',
                'capacitaciones',
            ])
            ->whereHas('sede', fn ($sede) => $sede->where('institucion_id', $institution->id))
            ->findOrFail($personalId);
    }

    /** @param array<string, mixed> $data */
    public function create(Institucion $institution, array $data): PersonalInstitucional
    {
        return DB::transaction(function () use ($institution, $data): PersonalInstitucional {
            $lockedInstitution = Institucion::query()->lockForUpdate()->findOrFail($institution->id);
            $sede = $this->activeSede($lockedInstitution, (int) $data['sede_id']);
            $role = $this->tenantRole($lockedInstitution, (int) $data['role_id']);
            $user = User::query()->create([
                'institucion_id' => $lockedInstitution->id,
                'sede_default_id' => $sede->id,
                'tipo_documento' => $data['tipo_documento'],
                'numero_documento' => trim($data['numero_documento']),
                'nombres' => trim($data['nombres']),
                'apellido_paterno' => trim($data['apellido_paterno']),
                'apellido_materno' => $this->nullableTrim($data['apellido_materno'] ?? null),
                'name' => $this->displayName($data),
                'email' => mb_strtolower(trim($data['email'])),
                'telefono_movil' => $this->nullableTrim($data['telefono_movil'] ?? null),
                'estado' => $this->accountStatus($data['estado_laboral']),
                'password' => $data['password_inicial'],
            ]);

            $personal = $this->personalFromData($user, $sede, $data);
            $user->roles()->sync([$role->id]);

            return $personal->load(['user.roles', 'sede']);
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Institucion $institution, int $personalId, array $data, int $actorId): PersonalInstitucional
    {
        return DB::transaction(function () use ($institution, $personalId, $data, $actorId): PersonalInstitucional {
            $personal = $this->find($institution, $personalId);
            $personal = PersonalInstitucional::query()->lockForUpdate()->findOrFail($personal->id);
            $user = User::query()->lockForUpdate()->findOrFail($personal->user_id);

            if ((int) $user->id === $actorId && $data['estado_laboral'] !== 'activo') {
                throw new InstitutionalRuleViolation('No puedes suspender o cesar tu propia cuenta.', 'Acción no permitida', 403);
            }

            $sede = $this->activeSede($institution, (int) $data['sede_id']);
            $role = $this->tenantRole($institution, (int) $data['role_id']);
            if ((int) $user->id === $actorId && ! $user->roles()->whereKey($role->id)->exists()) {
                throw new InstitutionalRuleViolation('No puedes cambiar el rol de tu propia cuenta.', 'Acción no permitida', 403);
            }

            $user->fill([
                'sede_default_id' => $sede->id,
                'tipo_documento' => $data['tipo_documento'],
                'numero_documento' => trim($data['numero_documento']),
                'nombres' => trim($data['nombres']),
                'apellido_paterno' => trim($data['apellido_paterno']),
                'apellido_materno' => $this->nullableTrim($data['apellido_materno'] ?? null),
                'name' => $this->displayName($data),
                'email' => mb_strtolower(trim($data['email'])),
                'telefono_movil' => $this->nullableTrim($data['telefono_movil'] ?? null),
                'estado' => $this->accountStatus($data['estado_laboral']),
            ]);
            if (! empty($data['password_inicial'])) {
                $user->password = $data['password_inicial'];
            }
            $user->save();

            $personal->fill($this->staffAttributes($data, $sede));
            $personal->fecha_cese = $data['estado_laboral'] === 'cesado'
                ? ($personal->fecha_cese ?? today())
                : null;
            $personal->save();
            $user->roles()->sync([$role->id]);

            return $this->find($institution, (int) $personal->id);
        });
    }

    public function delete(Institucion $institution, int $personalId, int $actorId): void
    {
        DB::transaction(function () use ($institution, $personalId, $actorId): void {
            $personal = $this->find($institution, $personalId);
            if ((int) $personal->user_id === $actorId) {
                throw new InstitutionalRuleViolation('No puedes eliminar tu propia cuenta.', 'Acción no permitida', 403);
            }

            $personal = PersonalInstitucional::query()->lockForUpdate()->findOrFail($personal->id);
            $user = User::query()->lockForUpdate()->findOrFail($personal->user_id);
            $personal->update(['estado_laboral' => 'cesado', 'fecha_cese' => today()]);
            $user->update(['estado' => 'inactivo']);
            $personal->delete();
            $user->delete();
        });
    }

    private function personalFromData(User $user, Sede $sede, array $data): PersonalInstitucional
    {
        return PersonalInstitucional::query()->create([
            ...$this->staffAttributes($data, $sede),
            'user_id' => $user->id,
            'fecha_cese' => $data['estado_laboral'] === 'cesado' ? today() : null,
        ]);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function staffAttributes(array $data, Sede $sede): array
    {
        return [
            'sede_id' => $sede->id,
            'codigo_empleado' => trim($data['codigo_empleado']),
            'cargo' => trim($data['cargo']),
            'especialidad_pedagogica' => $this->nullableTrim($data['especialidad_pedagogica'] ?? null),
            'tipo_contrato' => $data['tipo_contrato'],
            'fecha_ingreso' => $data['fecha_ingreso'],
            'numero_colegiatura' => $this->nullableTrim($data['numero_colegiatura'] ?? null),
            'ficha_medica_json' => $this->medicalData($data['ficha_medica_json'] ?? null),
            'estado_laboral' => $data['estado_laboral'],
        ];
    }

    private function activeSede(Institucion $institution, int $sedeId): Sede
    {
        return $institution->sedes()->where('activo', true)->findOrFail($sedeId);
    }

    private function tenantRole(Institucion $institution, int $roleId): Role
    {
        return $institution->roles()->where('guard_name', 'web')
            ->where('name', '!=', 'superadmin_saas')->findOrFail($roleId);
    }

    private function accountStatus(string $laborStatus): string
    {
        return match ($laborStatus) {
            'activo' => 'activo',
            'licencia' => 'suspendido',
            'cesado' => 'inactivo',
        };
    }

    /** @param array<string, mixed> $data */
    private function displayName(array $data): string
    {
        return trim(implode(' ', array_filter([
            trim($data['nombres']),
            trim($data['apellido_paterno']),
            trim($data['apellido_materno'] ?? ''),
        ])));
    }

    private function nullableTrim(?string $value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    /** @param array<string, string>|null $medical */
    private function medicalData(?array $medical): ?array
    {
        if ($medical === null) {
            return null;
        }
        $medical = array_filter(array_map(static fn ($value): string => trim((string) $value), $medical));
        return $medical === [] ? null : $medical;
    }
}
