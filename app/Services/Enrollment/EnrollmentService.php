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
use App\Support\DataTableParameters;
use App\Support\QuotaUsage;
use Illuminate\Database\Eloquent\Builder;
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

    /** @return array{active_enrollments_count:int,sections:\Illuminate\Database\Eloquent\Collection,students_used:int,student_limit:int|null,quota_percent:float|null,quota_label:string|null,quota_bar_width:float|null,plan_name:string|null} */
    public function listing(Institucion $institution, Sede $sede, AnioEscolar $schoolYear): array
    {
        Gate::authorize('viewEnrollments', $institution);
        $this->assertContext($institution, $sede, $schoolYear);
        $subscription = $this->planFeatures->currentSubscription($institution);
        $used = $this->activeStudentCount($institution, $schoolYear);
        $limit = $this->planFeatures->effectiveLimit($subscription, 'max_estudiantes');
        $base = Matricula::query()->forInstitution((int) $institution->id)
            ->forSede((int) $sede->id)->where('matriculas.anio_escolar_id', (int) $schoolYear->id);
        $sections = Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $schoolYear->id)->where('activo', true)
            ->with('grado.nivel')
            ->withCount(['matriculas as matriculas_ocupadas_count' => fn ($query) => $query->whereIn('estado', self::ACTIVE_ENROLLMENT_STATES)])
            ->orderBy('grado_id')->orderBy('nombre')->get();

        return [
            'active_enrollments_count' => (clone $base)->whereIn('estado', self::ACTIVE_ENROLLMENT_STATES)->count(),
            'sections' => $sections,
            'available_students_count' => Estudiante::query()->forInstitution((int) $institution->id)
                ->where('estado_general', 'activo')
                ->whereDoesntHave('matriculas', fn ($query) => $query->withTrashed()->where('anio_escolar_id', $schoolYear->id))->count(),
            'available_seats' => (int) $sections->sum(fn (Seccion $section): int => max(0, (int) $section->aforo_maximo - (int) $section->matriculas_ocupadas_count)),
            'students_used' => $used,
            'student_limit' => $limit,
            'quota_percent' => QuotaUsage::percentage($used, $limit),
            'quota_label' => QuotaUsage::label(QuotaUsage::percentage($used, $limit)),
            'quota_bar_width' => QuotaUsage::barWidth(QuotaUsage::percentage($used, $limit)),
            'plan_name' => $subscription?->plan?->nombre,
        ];
    }

    /** @param array<string, mixed> $filters
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:array<int,array<string,mixed>>}
     */
    public function dataTable(
        Institucion $institution,
        Sede $sede,
        AnioEscolar $schoolYear,
        DataTableParameters $parameters,
        array $filters,
    ): array {
        Gate::authorize('viewEnrollments', $institution);
        $this->assertContext($institution, $sede, $schoolYear);

        $base = Matricula::query()->forInstitution((int) $institution->id)
            ->forSede((int) $sede->id)->where('matriculas.anio_escolar_id', (int) $schoolYear->id);
        $recordsTotal = (clone $base)->count();
        $query = (clone $base);

        if (filled($filters['estado'] ?? null)) {
            $query->where('matriculas.estado', $filters['estado']);
        }
        if (filled($filters['grado'] ?? null)) {
            $query->whereHas('seccion', fn (Builder $section) => $section->where('grado_id', (int) $filters['grado']));
        }
        if (filled($filters['seccion'] ?? null)) {
            $query->where('matriculas.seccion_id', (int) $filters['seccion']);
        }
        if (filled($filters['nivel'] ?? null)) {
            $query->whereHas('seccion.grado.nivel', fn (Builder $level) => $level->where('nombre', $filters['nivel']));
        }
        if ($parameters->search !== '') {
            $pattern = '%'.DataTableParameters::escapeLike($parameters->search).'%';
            $query->where(function (Builder $search) use ($pattern): void {
                $search->whereRaw("matriculas.codigo_matricula LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('estudiante', function (Builder $student) use ($pattern): void {
                        $student->where(function (Builder $terms) use ($pattern): void {
                            foreach (['nombres', 'apellido_paterno', 'apellido_materno', 'numero_documento', 'codigo_estudiante_siagie'] as $column) {
                                $terms->orWhereRaw("estudiantes.{$column} LIKE ? ESCAPE '!'", [$pattern]);
                            }
                        });
                    })
                    ->orWhereHas('seccion.grado', fn (Builder $grade) => $grade->whereRaw("grados.nombre LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('seccion', fn (Builder $section) => $section->whereRaw("secciones.nombre LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('seccion.grado.nivel', fn (Builder $level) => $level->whereRaw("niveles_educativos.nombre LIKE ? ESCAPE '!'", [$pattern]));
            });
        }

        $recordsFiltered = (clone $query)->count();
        $rows = $query
            ->leftJoin('estudiantes as student_order', 'student_order.id', '=', 'matriculas.estudiante_id')
            ->leftJoin('secciones as section_order', 'section_order.id', '=', 'matriculas.seccion_id')
            ->leftJoin('grados as grade_order', 'grade_order.id', '=', 'section_order.grado_id')
            ->leftJoin('niveles_educativos as level_order', 'level_order.id', '=', 'grade_order.nivel_id')
            ->select('matriculas.*')
            ->with([
                'estudiante:id,institucion_id,codigo_estudiante_siagie,tipo_documento,numero_documento,nombres,apellido_paterno,apellido_materno',
                'seccion' => fn ($section) => $section->with('grado.nivel')
                    ->withCount(['matriculas as matriculas_ocupadas_count' => fn ($matriculas) => $matriculas
                        ->whereIn('estado', self::ACTIVE_ENROLLMENT_STATES)]),
            ])
            ->withCount('movimientos')
            ->withCount(['cuentasPorCobrar as cuotas_impagas_count' => fn ($accounts) => $accounts
                ->where('saldo_pendiente', '>', 0)->whereIn('estado', ['pendiente', 'pagado_parcial', 'vencido'])])
            ->orderBy($parameters->orderColumn ?? 'student_order.apellido_paterno', $parameters->orderDirection)
            ->orderBy('matriculas.id')
            ->offset($parameters->start)->limit($parameters->length)->get();

        $data = $rows->map(static function (Matricula $enrollment): array {
            $student = $enrollment->estudiante;
            $section = $enrollment->seccion;
            $grade = $section?->grado;
            $capacity = (int) ($section?->aforo_maximo ?? 0);
            $occupied = (int) ($section?->matriculas_ocupadas_count ?? 0);

            return [
                'id' => (int) $enrollment->id,
                'codigo' => $enrollment->codigo_matricula,
                'estudiante' => trim(($student?->nombres ?? '').' '.($student?->apellido_paterno ?? '').' '.($student?->apellido_materno ?? '')),
                'iniciales' => mb_strtoupper(mb_substr($student?->nombres ?? '?', 0, 1).mb_substr($student?->apellido_paterno ?? '', 0, 1)),
                'tipo_documento' => $student?->tipo_documento,
                'numero_documento' => $student?->numero_documento,
                'codigo_siagie' => $student?->codigo_estudiante_siagie,
                'nivel' => $grade?->nivel?->nombre,
                'grado' => $grade?->nombre,
                'grado_id' => $grade?->id,
                'seccion' => $section?->nombre,
                'seccion_id' => $section?->id,
                'aforo' => $capacity,
                'ocupadas' => $occupied,
                'fecha_matricula' => $enrollment->fecha_matricula?->format('Y-m-d'),
                'tipo_matricula' => $enrollment->tipo_matricula,
                'estado' => $enrollment->estado,
                'movimientos_count' => (int) $enrollment->movimientos_count,
                'cuotas_impagas_count' => (int) $enrollment->cuotas_impagas_count,
            ];
        })->all();

        return $parameters->response($recordsTotal, $recordsFiltered, $data);
    }

    /** @return array<int, array{id:int,label:string}> */
    public function availableStudentOptions(Institucion $institution, AnioEscolar $schoolYear, string $search): array
    {
        Gate::authorize('viewEnrollments', $institution);
        abort_unless((int) $schoolYear->institucion_id === (int) $institution->id, 404);

        $query = Estudiante::query()->forInstitution((int) $institution->id)
            ->where('estado_general', 'activo')
            ->whereDoesntHave('matriculas', fn ($matriculas) => $matriculas->withTrashed()->where('anio_escolar_id', $schoolYear->id));
        if (trim($search) !== '') {
            $pattern = '%'.DataTableParameters::escapeLike(trim($search)).'%';
            $query->where(function (Builder $builder) use ($pattern): void {
                foreach (['nombres', 'apellido_paterno', 'apellido_materno', 'numero_documento', 'codigo_estudiante_siagie'] as $column) {
                    $builder->orWhereRaw("estudiantes.{$column} LIKE ? ESCAPE '!'", [$pattern]);
                }
            });
        }

        return $query->orderBy('apellido_paterno')->orderBy('nombres')->limit(25)->get()
            ->map(static fn (Estudiante $student): array => [
                'id' => (int) $student->id,
                'label' => trim($student->apellido_paterno.' '.$student->apellido_materno.' '.$student->nombres)
                    .' · '.$student->tipo_documento.' '.$student->numero_documento,
            ])->all();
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
