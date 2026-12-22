<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\PeriodoEvaluacion;
use App\Models\PersonalInstitucional;
use App\Models\PlanSuscripcion;
use App\Models\Role;
use App\Models\Sede;
use App\Models\SuscripcionInstitucion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class DemoFeatureTestCase extends TestCase
{
    use RefreshDatabase;

    protected Institucion $institution;
    protected Sede $mainSite;
    protected AnioEscolar $schoolYear;
    protected PeriodoEvaluacion $firstPeriod;
    protected User $superAdmin;
    protected User $director;
    protected User $teacher;
    protected PersonalInstitucional $directorStaff;
    protected PersonalInstitucional $teacherStaff;
    protected User $guardianUser;
    protected Apoderado $guardian;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2026-12-16 12:00:00');
        \Carbon\Carbon::setTestNow('2026-12-16 12:00:00');
        $this->seed();

        $this->institution = Institucion::query()->where('ruc', '20609988776')->firstOrFail();
        $this->mainSite = $this->institution->sedes()->where('es_principal', true)->firstOrFail();
        $this->schoolYear = $this->institution->aniosEscolares()->where('anio', 2026)->firstOrFail();
        $this->firstPeriod = PeriodoEvaluacion::query()->where('anio_escolar_id', $this->schoolYear->id)
            ->where('numero_orden', 1)->firstOrFail();
        $this->superAdmin = User::query()->where('email', 'superadmin@sistema.pe')->firstOrFail();
        $this->director = User::query()->where('email', 'director@innova-ebr.demo')->firstOrFail();
        $this->teacher = User::query()->where('email', 'docente@innova-ebr.demo')->firstOrFail();
        $this->directorStaff = $this->director->personalInstitucional()->firstOrFail();
        $this->teacherStaff = $this->teacher->personalInstitucional()->firstOrFail();
        $this->guardian = Apoderado::query()->where('institucion_id', $this->institution->id)->firstOrFail();
        $this->guardianUser = User::query()->findOrFail($this->guardian->user_id);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        \Carbon\Carbon::setTestNow();
        parent::tearDown();
    }

    protected function enrollmentForLevel(string $level): Matricula
    {
        return Matricula::query()->forInstitution((int) $this->institution->id)
            ->forAnioEscolar((int) $this->schoolYear->id)
            ->whereHas('seccion.grado.nivel', fn ($query) => $query->where('nombre', $level))
            ->with(['estudiante', 'seccion.grado.nivel'])
            ->firstOrFail();
    }

    protected function role(string $name, ?int $institutionId = null): Role
    {
        return Role::query()->where('institucion_id', $institutionId ?? $this->institution->id)
            ->where('name', $name)->firstOrFail();
    }

    protected function subscription(string $slug): SuscripcionInstitucion
    {
        $plan = PlanSuscripcion::query()->where('slug', $slug)->firstOrFail();
        $subscription = $this->institution->suscripciones()->where('ciclo', 'anual')->firstOrFail();
        $subscription->update([
            'plan_id' => $plan->id,
            'estado' => 'activa',
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2027-01-01',
            'limites_override_json' => null,
        ]);

        return $subscription->refresh();
    }

    /** @return array<string, mixed> */
    protected function onboardingPayload(string $suffix = 'b', string $plan = 'pro'): array
    {
        return [
            'ruc' => $suffix === 'b' ? '20609988777' : '20609988000',
            'razon_social' => 'Institución '.strtoupper($suffix).' S.A.C.',
            'nombre_comercial' => 'Colegio '.strtoupper($suffix),
            'sede_nombre' => 'Sede Principal',
            'anio' => 2027,
            'anio_fecha_inicio' => '2027-01-01',
            'anio_fecha_fin' => '2027-12-31',
            'plan_slug' => $plan,
            'ciclo' => 'anual',
            'admin_nombres' => 'Ana',
            'admin_apellido_paterno' => 'Directora',
            'admin_apellido_materno' => 'Colegio',
            'admin_dni' => $suffix === 'b' ? '71234001' : '71234002',
            'admin_email' => 'directora+'.strtolower($suffix).'@colegio.demo',
            'admin_password' => 'Segura2027!Clave',
            'admin_password_confirmation' => 'Segura2027!Clave',
        ];
    }
}
