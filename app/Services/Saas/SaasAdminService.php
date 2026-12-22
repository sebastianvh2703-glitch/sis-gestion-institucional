<?php

declare(strict_types=1);

namespace App\Services\Saas;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\AnioEscolar;
use App\Models\EscalaCalificacion;
use App\Models\Institucion;
use App\Models\PersonalInstitucional;
use App\Models\Permission;
use App\Models\PlanSuscripcion;
use App\Models\Role;
use App\Models\Sede;
use App\Models\SuscripcionInstitucion;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Institutional\RolePermissionCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use JsonException;

class SaasAdminService
{
    private const OVERRIDE_MODULES = [
        'institucional', 'academica', 'asistencia', 'tesoreria', 'agenda', 'chat', 'social',
        'comunicados', 'analitica_avanzada', 'asistente_ia', 'alertas_riesgo',
    ];

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /** @return \Illuminate\Database\Eloquent\Collection<int, Institucion> */
    public function institutionsPage(): \Illuminate\Database\Eloquent\Collection
    {
        return Institucion::query()->withCount(['sedes', 'estudiantes'])
            ->with('suscripcionVigente.plan')->orderBy('nombre_comercial')->orderBy('razon_social')->get();
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, PlanSuscripcion> */
    public function plans(): \Illuminate\Database\Eloquent\Collection
    {
        return PlanSuscripcion::query()->withCount('suscripciones')->orderBy('precio_mensual')->get();
    }

    /** @param array<string, mixed> $data */
    public function onboard(array $data, User $actor): Institucion
    {
        return DB::transaction(function () use ($data, $actor): Institucion {
            $plan = PlanSuscripcion::query()->where('slug', $data['plan_slug'])->where('activo', true)->firstOrFail();
            $institution = Institucion::query()->create([
                'ruc' => $data['ruc'], 'razon_social' => trim($data['razon_social']),
                'nombre_comercial' => filled($data['nombre_comercial'] ?? null) ? trim($data['nombre_comercial']) : $data['razon_social'],
                'codigo_modular_general' => $data['codigo_modular_general'] ?? null,
                'direccion_fiscal' => $data['direccion_fiscal'] ?? null,
                'telefono' => $data['telefono'] ?? null, 'email_contacto' => $data['email_contacto'] ?? null,
                'configuracion_json' => ['moneda' => 'PEN', 'zona_horaria' => 'America/Lima', 'redondeo' => 2],
                'activo' => true,
            ]);
            $site = $institution->sedes()->create([
                'codigo_local' => $data['sede_codigo_local'] ?? null,
                'nombre' => trim($data['sede_nombre']), 'direccion' => $data['sede_direccion'] ?? null,
                'ubigeo' => $data['sede_ubigeo'] ?? null, 'es_principal' => true, 'activo' => true,
            ]);
            $year = $institution->aniosEscolares()->create([
                'anio' => (int) $data['anio'], 'nombre' => 'Año Escolar '.(int) $data['anio'],
                'fecha_inicio' => $data['anio_fecha_inicio'], 'fecha_fin' => $data['anio_fecha_fin'],
                'estado' => 'activo', 'permitir_notas_extemporaneas' => false,
            ]);
            $start = CarbonImmutable::today();
            $end = match ($data['ciclo']) {
                'trial' => $start->addDays(30),
                'mensual' => $start->addMonthNoOverflow(),
                default => $start->addYearNoOverflow(),
            };
            $subscription = $institution->suscripciones()->create([
                'plan_id' => $plan->id, 'ciclo' => $data['ciclo'],
                'fecha_inicio' => $start->toDateString(), 'fecha_fin' => $end->toDateString(),
                'estado' => $data['ciclo'] === 'trial' ? 'trial' : 'activa',
                'limites_override_json' => null,
            ]);

            $roles = $this->createInstitutionRoles($institution);
            $fullName = trim($data['admin_nombres'].' '.$data['admin_apellido_paterno'].' '.($data['admin_apellido_materno'] ?? ''));
            $director = User::query()->create([
                'name' => $fullName, 'institucion_id' => $institution->id, 'sede_default_id' => $site->id,
                'tipo_documento' => 'DNI', 'numero_documento' => $data['admin_dni'],
                'nombres' => trim($data['admin_nombres']), 'apellido_paterno' => trim($data['admin_apellido_paterno']),
                'apellido_materno' => filled($data['admin_apellido_materno'] ?? null) ? trim($data['admin_apellido_materno']) : null,
                'email' => Str::lower(trim($data['admin_email'])), 'telefono_movil' => $data['admin_telefono'] ?? null,
                'estado' => 'activo', 'email_verified_at' => now(),
                'password' => $data['admin_password'],
            ]);
            $director->es_superadmin = false;
            $director->save();
            $director->roles()->sync([$roles['promotor_director']->id]);
            PersonalInstitucional::query()->updateOrCreate(
                ['user_id' => $director->id],
                [
                    'sede_id' => $site->id, 'codigo_empleado' => 'DIR-'.$director->id,
                    'cargo' => 'Promotor(a) / Director(a)', 'tipo_contrato' => 'planilla',
                    'fecha_ingreso' => today(), 'estado_laboral' => 'activo',
                ],
            );
            foreach ([
                ['AD', 'Logro Destacado', 18, 20, 19, true, '#2563EB'],
                ['A', 'Logro Esperado', 14, 17.99, 16, true, '#16A34A'],
                ['B', 'En Proceso', 11, 13.99, 12, false, '#D97706'],
                ['C', 'En Inicio', 0, 10.99, 7, false, '#DC2626'],
            ] as [$code, $label, $min, $max, $equivalent, $passing, $color]) {
                EscalaCalificacion::query()->updateOrCreate(
                    ['institucion_id' => $institution->id, 'nivel_id' => null, 'codigo' => $code],
                    ['etiqueta' => $label, 'valor_numerico_min' => $min, 'valor_numerico_max' => $max,
                        'valor_equivalente' => $equivalent, 'es_aprobatorio' => $passing, 'color_hex' => $color],
                );
            }

            $this->auditLogger->log(
                (int) $institution->id, (int) $actor->id, 'ALTA_INSTITUCION_SAAS', 'instituciones', (int) $institution->id,
                null, [
                    'ruc' => $institution->ruc, 'plan' => $plan->slug, 'subscription_id' => (int) $subscription->id,
                    'sede_id' => (int) $site->id, 'anio_escolar_id' => (int) $year->id, 'director_user_id' => (int) $director->id,
                ],
            );

            return $institution->load(['sedes', 'aniosEscolares', 'suscripcionVigente.plan']);
        });
    }

    /** @param array<string, mixed> $data */
    public function updateSubscription(Institucion $institution, array $data, User $actor): SuscripcionInstitucion
    {
        return DB::transaction(function () use ($institution, $data, $actor): SuscripcionInstitucion {
            $lockedInstitution = Institucion::query()->lockForUpdate()->findOrFail($institution->id);
            $plan = PlanSuscripcion::query()->where('activo', true)->lockForUpdate()->findOrFail((int) $data['plan_id']);
            $subscription = $lockedInstitution->suscripciones()->lockForUpdate()
                ->orderByDesc('fecha_inicio')->orderByDesc('id')->first();
            $before = $subscription?->only(['plan_id', 'ciclo', 'fecha_inicio', 'fecha_fin', 'estado', 'limites_override_json']);
            $subscription ??= new SuscripcionInstitucion(['institucion_id' => $lockedInstitution->id]);
            $subscription->fill([
                'plan_id' => $plan->id, 'ciclo' => $data['ciclo'], 'fecha_inicio' => $data['fecha_inicio'],
                'fecha_fin' => $data['fecha_fin'] ?? null, 'estado' => $data['estado'],
                'limites_override_json' => $this->decodeOverrides($data['limites_override_json'] ?? null),
            ])->save();

            $this->auditLogger->log(
                (int) $lockedInstitution->id, (int) $actor->id, 'CAMBIO_SUSCRIPCION_PLAN', 'suscripciones_institucion', (int) $subscription->id,
                $before, $subscription->only(['plan_id', 'ciclo', 'fecha_inicio', 'fecha_fin', 'estado', 'limites_override_json']),
            );

            return $subscription->load('plan');
        });
    }

    /** @param array<string, mixed> $data */
    public function updatePlan(PlanSuscripcion $plan, array $data, User $actor): PlanSuscripcion
    {
        return DB::transaction(function () use ($plan, $data, $actor): PlanSuscripcion {
            $lockedPlan = PlanSuscripcion::query()->lockForUpdate()->findOrFail($plan->id);
            $before = $lockedPlan->only([
                'nombre', 'precio_mensual', 'precio_anual', 'max_sedes', 'max_estudiantes',
                'max_almacenamiento_mb', 'marca_blanca', 'modulos_habilitados_json', 'activo',
            ]);
            $lockedPlan->fill([
                'nombre' => trim($data['nombre']), 'precio_mensual' => $data['precio_mensual'],
                'precio_anual' => $data['precio_anual'], 'max_sedes' => $data['max_sedes'],
                'max_estudiantes' => $data['max_estudiantes'], 'max_almacenamiento_mb' => $data['max_almacenamiento_mb'],
                'marca_blanca' => (bool) $data['marca_blanca'],
                'modulos_habilitados_json' => array_values(array_unique($data['modulos_habilitados'])),
                'activo' => (bool) $data['activo'],
            ])->save();
            $this->auditLogger->log(
                null, (int) $actor->id, 'ACTUALIZACION_PLAN_SAAS', 'planes_suscripcion', (int) $lockedPlan->id,
                $before, $lockedPlan->only(array_keys($before)),
            );

            return $lockedPlan->refresh();
        });
    }

    public function auditContextSwitch(?int $oldInstitutionId, Institucion $newInstitution, User $actor): void
    {
        $this->auditLogger->log(
            (int) $newInstitution->id, (int) $actor->id, 'CAMBIO_CONTEXTO_SUPERADMIN', 'instituciones', (int) $newInstitution->id,
            ['institucion_activa_id' => $oldInstitutionId], ['institucion_activa_id' => (int) $newInstitution->id],
        );
    }

    /** @return array<string, Role> */
    private function createInstitutionRoles(Institucion $institution): array
    {
        $permissionNames = RolePermissionCatalog::names();
        foreach ($permissionNames as $permissionName) {
            Permission::query()->firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
        }
        $permissions = Permission::query()->where('guard_name', 'web')->whereIn('name', $permissionNames)->get()->keyBy('name');
        $sets = RolePermissionCatalog::defaultsByRole();
        $roles = [];
        foreach ($sets as $name => $permissionSet) {
            $role = Role::query()->updateOrCreate(
                ['institucion_id' => $institution->id, 'name' => $name, 'guard_name' => 'web'],
            );
            $ids = collect($permissionSet)->map(fn (string $permission): ?int => $permissions->get($permission)?->id)->filter()->all();
            $role->permissions()->sync($ids);
            $roles[$name] = $role;
        }

        return $roles;
    }

    /** @return array<string, mixed>|null */
    private function decodeOverrides(?string $json): ?array
    {
        if (! filled($json)) {
            return null;
        }
        try {
            $overrides = json_decode((string) $json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InstitutionalRuleViolation('Los límites personalizados deben contener JSON válido.', 'JSON inválido', 422);
        }
        if (! is_array($overrides) || array_is_list($overrides)) {
            throw new InstitutionalRuleViolation('Los límites personalizados deben ser un objeto JSON con nombres de campos.', 'Formato de límites inválido', 422);
        }
        $allowedKeys = ['max_sedes', 'max_estudiantes', 'max_almacenamiento_mb', 'modulos_habilitados'];
        if (array_diff(array_keys($overrides), $allowedKeys) !== []) {
            throw new InstitutionalRuleViolation('Los límites personalizados contienen campos no permitidos.', 'Límite inválido', 422);
        }

        $limits = ['max_sedes' => 65535, 'max_estudiantes' => 4294967295, 'max_almacenamiento_mb' => 4294967295];
        foreach ($limits as $limit => $maximum) {
            if (! array_key_exists($limit, $overrides)) {
                continue;
            }
            $value = $overrides[$limit];
            $isInteger = is_int($value) || (is_string($value) && preg_match('/^[0-9]+$/', $value) === 1);
            $number = $isInteger ? (int) $value : 0;
            if (! $isInteger || $number < 1 || $number > $maximum) {
                throw new InstitutionalRuleViolation("El límite {$limit} debe ser un entero entre 1 y {$maximum}.", 'Límite inválido', 422);
            }
            $overrides[$limit] = $number;
        }

        if (array_key_exists('modulos_habilitados', $overrides)) {
            $modules = $overrides['modulos_habilitados'];
            if (! is_array($modules)) {
                throw new InstitutionalRuleViolation('Los módulos personalizados deben ser una lista o un mapa booleano.', 'Módulos inválidos', 422);
            }
            if (array_is_list($modules)) {
                foreach ($modules as $module) {
                    if (! is_string($module) || ! in_array($module, self::OVERRIDE_MODULES, true)) {
                        throw new InstitutionalRuleViolation('La lista contiene un módulo desconocido.', 'Módulo inválido', 422);
                    }
                }
                $overrides['modulos_habilitados'] = array_values(array_unique($modules));
            } else {
                foreach ($modules as $module => $enabled) {
                    if (! in_array($module, self::OVERRIDE_MODULES, true) || ! is_bool($enabled)) {
                        throw new InstitutionalRuleViolation('El mapa de módulos solo admite claves conocidas y valores booleanos.', 'Módulos inválidos', 422);
                    }
                }
            }
        }

        return $overrides;
    }
}
