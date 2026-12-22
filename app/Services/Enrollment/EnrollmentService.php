<?php

declare(strict_types=1);

namespace App\Services\Enrollment;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\AnioEscolar;
use App\Models\Estudiante;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\MovimientoMatricula;
use App\Models\Seccion;
use App\Models\Sede;
use App\Services\Audit\AuditLogger;
use App\Services\Institutional\PlanFeatureAccess;
use App\Support\QuotaUsage;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EnrollmentService
{
    private const ACTIVE_ENROLLMENT_STATES = ['pre_matriculado', 'matriculado'];

    public function __construct(
        private readonly PlanFeatureAccess $planFeatures,
        private readonly AuditLogger $auditLogger,
    ) {}

    /** @return array{enrollments: \Illuminate\Database\Eloquent\Collection, students: \Illuminate\Database\Eloquent\Collection, sections: \Illuminate\Database\Eloquent\Collection, students_used: int, student_limit: int|null, quota_percent: float|null, quota_label: string|null, quota_bar_width: float|null, plan_name: string|null} */
    public function listing(Institucion $institution, Sede $sede, AnioEscolar $schoolYear): array
    {
        Gate::authorize('viewEnrollments', $institution);
        $this->assertContext($institution, $sede, $schoolYear);
        $subscription = $this->planFeatures->currentSubscription($institution);
        $used = $this->activeStudentCount($institution, $schoolYear);
        $limit = $this->planFeatures->effectiveLimit($subscription, 'max_estudiantes');
        return [
            'enrollments' => Matricula::query()->forInstitution((int) $institution->id)
                ->forSede((int) $sede->id)->forAnioEscolar((int) $schoolYear->id)
                ->with([
                    'estudiante:id,institucion_id,codigo_estudiante_siagie,tipo_documento,numero_documento,nombres,apellido_paterno,apellido_materno',
                    'seccion' => fn ($query) => $query->with('grado.nivel')
                        ->withCount(['matriculas as matriculas_ocupadas_count' => fn ($matriculas) => $matriculas
                            ->whereIn('estado', self::ACTIVE_ENROLLMENT_STATES)]),
                ])
                ->withCount('movimientos')
                ->withCount(['cuentasPorCobrar as cuotas_impagas_count' => fn ($query) => $query
                    ->where('saldo_pendiente', '>', 0)->whereIn('estado', ['pendiente', 'pagado_parcial', 'vencido'])])
                ->orderBy('estado')->orderBy('codigo_matricula')->get(),
            'students' => Estudiante::query()->forInstitution((int) $institution->id)
                ->where('estado_general', 'activo')
                ->whereDoesntHave('matriculas', fn ($query) => $query->withTrashed()->where('anio_escolar_id', $schoolYear->id))
                ->orderBy('apellido_paterno')->orderBy('nombres')->get(),
            'sections' => Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $schoolYear->id)->where('activo', true)
                ->with('grado.nivel')
                ->withCount(['matriculas as matriculas_ocupadas_count' => fn ($query) => $query->whereIn('estado', self::ACTIVE_ENROLLMENT_STATES)])
                ->orderBy('grado_id')->orderBy('nombre')->get(),
            'students_used' => $used,
            'student_limit' => $limit,
            'quota_percent' => QuotaUsage::percentage($used, $limit),
            'quota_label' => QuotaUsage::label(QuotaUsage::percentage($used, $limit)),
            'quota_bar_width' => QuotaUsage::barWidth(QuotaUsage::percentage($used, $limit)),
            'plan_name' => $subscription?->plan?->nombre,
        ];
    }

    public function find(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, int $enrollmentId): Matricula
    {
        Gate::authorize('viewEnrollments', $institution);
        $enrollment = Matricula::query()->forInstitution((int) $institution->id)
            ->forSede((int) $sede->id)->forAnioEscolar((int) $schoolYear->id)
            ->with([
                'estudiante:id,institucion_id,codigo_estudiante_siagie,tipo_documento,numero_documento,nombres,apellido_paterno,apellido_materno',
                'seccion' => fn ($query) => $query->with('grado.nivel')
                    ->withCount(['matriculas as matriculas_ocupadas_count' => fn ($matriculas) => $matriculas
                        ->whereIn('estado', self::ACTIVE_ENROLLMENT_STATES)]),
                'movimientos.seccionOrigen',
                'movimientos.seccionDestino',
                'movimientos.usuario:id,name',
            ])
            ->findOrFail($enrollmentId);

        Gate::authorize('view', $enrollment);

        return $enrollment;
    }

    /** @param array<string, mixed> $data */
    public function create(
        Institucion $institution,
        Sede $sede,
        AnioEscolar $schoolYear,
        int $userId,
        array $data,
    ): Matricula {
        return DB::transaction(function () use ($institution, $sede, $schoolYear, $userId, $data): Matricula {
            Gate::authorize('manageEnrollments', $institution);
            AnioEscolar::query()->where('institucion_id', $institution->id)->lockForUpdate()->findOrFail($schoolYear->id);
            $this->assertContext($institution, $sede, $schoolYear);

            $student = Estudiante::query()->forInstitution((int) $institution->id)
                ->where('estado_general', 'activo')->lockForUpdate()->findOrFail((int) $data['estudiante_id']);

            $duplicate = Matricula::withTrashed()->where('anio_escolar_id', $schoolYear->id)
                ->where('estudiante_id', $student->id)->exists();
            if ($duplicate) {
                throw new InstitutionalRuleViolation(
                    'Este estudiante ya tiene una matrícula registrada para el año escolar activo.',
                    'Matrícula duplicada',
                    422,
                );
            }

            $this->assertStudentQuota($institution, $schoolYear);

            $section = $this->section($institution, $sede, $schoolYear, (int) $data['seccion_id'], true);
            $this->assertVacancy($section);

            $enrollment = Matricula::query()->create([
                'codigo_matricula' => sprintf('MAT-%d-%06d', $schoolYear->anio, $student->id),
                'anio_escolar_id' => $schoolYear->id,
                'estudiante_id' => $student->id,
                'seccion_id' => $section->id,
                ...Arr::only($data, ['fecha_matricula', 'tipo_matricula', 'condicion', 'estado', 'observaciones']),
                'usuario_registro_id' => $userId,
            ]);
            Gate::authorize('manage', $enrollment);
            $this->auditLogger->log((int) $institution->id, $userId, 'MATRICULA_CREADA', 'matriculas', (int) $enrollment->id,
                null, ['estudiante_id' => (int) $student->id, 'seccion_id' => (int) $section->id, 'estado' => $enrollment->estado]);

            return $this->find($institution, $sede, $schoolYear, (int) $enrollment->id);
        });
    }

    /** @param array<string, mixed> $data
     *  @return array{matricula: Matricula, movimiento: MovimientoMatricula}
     */
    public function move(
        Institucion $institution,
        Sede $sede,
        AnioEscolar $schoolYear,
        int $enrollmentId,
        int $userId,
        array $data,
    ): array {
        return DB::transaction(function () use ($institution, $sede, $schoolYear, $enrollmentId, $userId, $data): array {
            Gate::authorize('manageEnrollments', $institution);
            AnioEscolar::query()->where('institucion_id', $institution->id)->lockForUpdate()->findOrFail($schoolYear->id);
            $this->assertContext($institution, $sede, $schoolYear);

            $enrollment = Matricula::query()->forInstitution((int) $institution->id)
                ->forSede((int) $sede->id)->forAnioEscolar((int) $schoolYear->id)
                ->lockForUpdate()->findOrFail($enrollmentId);
            Gate::authorize('manage', $enrollment);

            if (! in_array($enrollment->estado, self::ACTIVE_ENROLLMENT_STATES, true)) {
                throw new InstitutionalRuleViolation(
                    'La matrícula ya fue retirada o trasladada y no admite nuevos movimientos.',
                    'Matrícula cerrada',
                    422,
                );
            }

            $beforeState = ['estado' => $enrollment->estado, 'seccion_id' => (int) $enrollment->seccion_id];
            $origin = $this->section($institution, $sede, $schoolYear, (int) $enrollment->seccion_id, true);
            $type = (string) $data['tipo_movimiento'];
            $destination = null;

            if ($type === 'cambio_seccion') {
                $destination = $this->section($institution, $sede, $schoolYear, (int) $data['seccion_destino_id'], true);
                if ((int) $destination->grado_id !== (int) $origin->grado_id) {
                    throw new InstitutionalRuleViolation(
                        'El cambio de sección debe conservar el mismo grado durante el año escolar.',
                        'Grado incompatible',
                        422,
                    );
                }
                if ((int) $destination->id === (int) $origin->id) {
                    throw new InstitutionalRuleViolation('Selecciona una sección distinta a la actual.', 'Sección sin cambios', 422);
                }
                $this->assertVacancy($destination, (int) $enrollment->id);
                $enrollment->seccion_id = $destination->id;
            } elseif ($type === 'retiro') {
                $enrollment->estado = 'retirado';
                $enrollment->estudiante()->update(['estado_general' => 'retirado']);
            } elseif ($type === 'traslado_externo') {
                $enrollment->estado = 'trasladado_salida';
                $enrollment->estudiante()->update(['estado_general' => 'trasladado']);
            } else {
                throw new InstitutionalRuleViolation('El tipo de movimiento no está permitido.', 'Movimiento no válido', 422);
            }

            $enrollment->save();
            $movement = $enrollment->movimientos()->create([
                'seccion_origen_id' => $origin->id,
                'seccion_destino_id' => $destination?->id,
                'tipo_movimiento' => $type,
                'motivo' => $data['motivo'],
                'fecha_efectiva' => $data['fecha_efectiva'],
                'usuario_id' => $userId,
            ]);
            Gate::authorize('manage', $movement);
            $this->auditLogger->log((int) $institution->id, $userId, 'MOVIMIENTO_MATRICULA', 'movimientos_matricula', (int) $movement->id,
                $beforeState,
                ['tipo_movimiento' => $type, 'estado' => $enrollment->estado, 'seccion_id' => (int) $enrollment->seccion_id]);

            return [
                'matricula' => $this->find($institution, $sede, $schoolYear, (int) $enrollment->id),
                'movimiento' => $movement->load(['seccionOrigen', 'seccionDestino', 'usuario']),
            ];
        });
    }

    private function section(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, int $sectionId, bool $lock): Seccion
    {
        $query = Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $schoolYear->id)->where('activo', true)->with('grado.nivel');
        if ($lock) {
            $query->lockForUpdate();
        }
        return $query->findOrFail($sectionId);
    }

    private function assertVacancy(Seccion $section, ?int $ignoreEnrollmentId = null): void
    {
        $query = Matricula::query()->where('seccion_id', $section->id)
            ->whereIn('estado', self::ACTIVE_ENROLLMENT_STATES);
        if ($ignoreEnrollmentId !== null) {
            $query->where('id', '!=', $ignoreEnrollmentId);
        }
        $occupied = $query->count();

        if ($occupied >= (int) $section->aforo_maximo) {
            throw new InstitutionalRuleViolation(
                "La sección {$section->nombre} alcanzó su aforo de {$section->aforo_maximo} estudiantes.",
                'Sección sin vacantes',
                422,
                ['aforo_maximo' => (int) $section->aforo_maximo, 'ocupadas' => $occupied],
            );
        }
    }

    private function assertStudentQuota(Institucion $institution, AnioEscolar $schoolYear): void
    {
        $subscription = $this->planFeatures->currentSubscription($institution);
        if ($subscription === null || $subscription->plan === null) {
            throw new InstitutionalRuleViolation(
                'No existe una suscripción vigente para esta institución. Activa un plan para matricular estudiantes.',
                'Suscripción no vigente',
                403,
            );
        }

        $limit = $this->planFeatures->effectiveLimit($subscription, 'max_estudiantes');
        $used = $this->activeStudentCount($institution, $schoolYear);
        if ($limit !== null && $used >= $limit) {
            throw new InstitutionalRuleViolation(
                "Tu plan {$subscription->plan->nombre} permite hasta {$limit} estudiantes matriculados en el año activo. Ya tienes {$used}.",
                'Límite de estudiantes alcanzado',
                403,
                ['limite' => $limit, 'actuales' => $used, 'plan' => $subscription->plan->nombre],
            );
        }
    }

    private function activeStudentCount(Institucion $institution, AnioEscolar $schoolYear): int
    {
        return (int) Matricula::query()->forInstitution((int) $institution->id)
            ->forAnioEscolar((int) $schoolYear->id)
            ->whereIn('estado', self::ACTIVE_ENROLLMENT_STATES)
            ->distinct()->count('estudiante_id');
    }

    private function assertContext(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, bool $lock = false): void
    {
        $sedeQuery = Sede::query()->where('institucion_id', $institution->id)->where('activo', true);
        if ($lock) {
            $sedeQuery->lockForUpdate();
        }
        $sedeQuery->findOrFail($sede->id);

        $yearQuery = AnioEscolar::query()->where('institucion_id', $institution->id)->where('estado', 'activo');
        if ($lock) {
            $yearQuery->lockForUpdate();
        }
        $yearQuery->findOrFail($schoolYear->id);
    }
}
