<?php

declare(strict_types=1);

namespace App\Services\Institutional;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\PeriodoEvaluacion;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationCenterService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AnioEscolarService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationCenterService $notifications,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(Institucion $institution, array $data): AnioEscolar
    {
        return DB::transaction(fn (): AnioEscolar => $institution->aniosEscolares()->create(
            [
                ...Arr::only($data, ['anio', 'nombre', 'fecha_inicio', 'fecha_fin', 'permitir_notas_extemporaneas']),
                'estado' => 'planificacion',
            ],
        ));
    }

    /** @param array<string, mixed> $data */
    public function update(Institucion $institution, int $yearId, array $data): AnioEscolar
    {
        return DB::transaction(function () use ($institution, $yearId, $data): AnioEscolar {
            $year = $institution->aniosEscolares()->lockForUpdate()->findOrFail($yearId);
            $this->assertYearEditable($year);

            $periodsOutsideNewRange = $year->periodos()
                ->where(fn ($query) => $query
                    ->whereDate('fecha_inicio', '<', $data['fecha_inicio'])
                    ->orWhereDate('fecha_fin', '>', $data['fecha_fin']))
                ->exists();
            if ($periodsOutsideNewRange) {
                throw new InstitutionalRuleViolation(
                    'Ajusta las fechas de los períodos antes de reducir el rango del año escolar.',
                    'El rango contiene períodos registrados',
                    422,
                );
            }

            $year->fill(Arr::only($data, [
                'anio', 'nombre', 'fecha_inicio', 'fecha_fin', 'permitir_notas_extemporaneas',
            ]))->save();

            return $year->loadCount('periodos');
        });
    }

    public function activate(Institucion $institution, int $yearId): AnioEscolar
    {
        return DB::transaction(function () use ($institution, $yearId): AnioEscolar {
            Institucion::query()->lockForUpdate()->findOrFail($institution->id);
            $year = $institution->aniosEscolares()->lockForUpdate()->findOrFail($yearId);

            if ($year->estado === 'cerrado') {
                throw new InstitutionalRuleViolation(
                    'Un año escolar cerrado conserva el historial y no se puede reabrir.',
                    'El año escolar ya está cerrado',
                    422,
                );
            }

            $anotherActiveYear = $institution->aniosEscolares()
                ->where('estado', 'activo')
                ->where('id', '!=', $year->id)
                ->lockForUpdate()
                ->first();

            if ($anotherActiveYear !== null) {
                throw new InstitutionalRuleViolation(
                    "Cierra el Año Escolar {$anotherActiveYear->anio} antes de activar {$year->anio}.",
                    'Ya existe un año escolar activo',
                    422,
                    ['anio_activo' => $anotherActiveYear->anio],
                );
            }

            $year->update(['estado' => 'activo']);

            return $year->loadCount('periodos');
        });
    }

    public function close(Institucion $institution, int $yearId, User $actor): AnioEscolar
    {
        return DB::transaction(function () use ($institution, $yearId, $actor): AnioEscolar {
            Institucion::query()->lockForUpdate()->findOrFail($institution->id);
            $year = $institution->aniosEscolares()->lockForUpdate()->findOrFail($yearId);

            if ($year->estado === 'cerrado') {
                throw new InstitutionalRuleViolation('El año escolar ya está cerrado.', 'Sin cambios', 422);
            }

            $before = $year->only(['estado', 'nombre', 'fecha_inicio', 'fecha_fin']);
            $closedAt = now();
            $year->periodos()
                ->where('estado', '!=', 'cerrado')
                ->update(['estado' => 'cerrado', 'fecha_cierre_notas' => $closedAt, 'updated_at' => $closedAt]);
            $year->update(['estado' => 'cerrado']);
            $this->auditLogger->log(
                (int) $institution->id, (int) $actor->id, 'CIERRE_ANIO_ESCOLAR', 'anios_escolares', (int) $year->id,
                $before, $year->fresh()->only(['estado', 'nombre', 'fecha_inicio', 'fecha_fin']),
            );
            $this->notifications->notifyMany(
                $this->notifications->institutionalUsers($institution, ['promotor_director', 'coordinador_academico', 'docente']),
                $institution, 'evaluacion', 'anio_escolar_cerrado', 'alta',
                'Año escolar cerrado',
                'Dirección cerró el año escolar y los periodos asociados. La edición ordinaria de notas quedó bloqueada.',
                '/institucional/anios-escolares', ['anio_escolar_id' => (int) $year->id],
            );

            return $year->loadCount('periodos');
        });
    }

    /** @return list<PeriodoEvaluacion> */
    public function periods(Institucion $institution, int $yearId): array
    {
        $year = $institution->aniosEscolares()->findOrFail($yearId);

        return $year->periodos()->orderBy('numero_orden')->get()->all();
    }

    /** @return list<PeriodoEvaluacion> */
    public function generatePeriods(Institucion $institution, int $yearId, string $type): array
    {
        return DB::transaction(function () use ($institution, $yearId, $type): array {
            Institucion::query()->lockForUpdate()->findOrFail($institution->id);
            $year = $institution->aniosEscolares()->lockForUpdate()->findOrFail($yearId);
            $this->assertYearEditable($year);

            if ($year->periodos()->exists()) {
                throw new InstitutionalRuleViolation(
                    'Este año ya tiene períodos. Edita los existentes o elimina los datos antes de generarlos nuevamente.',
                    'Ya existen períodos de evaluación',
                    422,
                );
            }

            $count = match ($type) {
                'bimestre' => 4,
                'trimestre' => 3,
                'semestre' => 2,
                default => throw new InstitutionalRuleViolation('El tipo de período no es válido.', 'Tipo no válido', 422),
            };
            $start = CarbonImmutable::parse($year->fecha_inicio)->startOfDay();
            $end = CarbonImmutable::parse($year->fecha_fin)->startOfDay();
            $totalDays = (int) $start->diffInDays($end) + 1;

            if ($totalDays < $count) {
                throw new InstitutionalRuleViolation(
                    'El rango del año escolar es demasiado corto para dividirlo en esa cantidad de períodos.',
                    'Rango de fechas insuficiente',
                    422,
                );
            }

            $roman = ['I', 'II', 'III', 'IV'];
            $created = [];

            for ($index = 0; $index < $count; $index++) {
                $segmentStart = (int) floor($index * $totalDays / $count);
                $segmentEnd = (int) floor(($index + 1) * $totalDays / $count) - 1;
                $created[] = $year->periodos()->create([
                    'tipo_periodo' => $type,
                    'nombre' => $roman[$index].' '.ucfirst($type),
                    'numero_orden' => $index + 1,
                    'fecha_inicio' => $start->addDays($segmentStart)->toDateString(),
                    'fecha_fin' => $start->addDays($segmentEnd)->toDateString(),
                    'estado' => 'pendiente',
                ]);
            }

            return $created;
        });
    }

    /** @param array<string, mixed> $data */
    public function createPeriod(Institucion $institution, int $yearId, array $data): PeriodoEvaluacion
    {
        return DB::transaction(function () use ($institution, $yearId, $data): PeriodoEvaluacion {
            $year = $institution->aniosEscolares()->lockForUpdate()->findOrFail($yearId);
            $this->assertYearEditable($year);
            $this->assertPeriodDatesWithinYear($year, $data['fecha_inicio'], $data['fecha_fin']);
            $this->assertNoPeriodOverlap($year, $data['fecha_inicio'], $data['fecha_fin']);

            return $year->periodos()->create([
                ...Arr::only($data, [
                    'tipo_periodo', 'nombre', 'numero_orden', 'fecha_inicio', 'fecha_fin',
                ]),
                'estado' => 'pendiente',
            ]);
        });
    }

    /** @param array<string, mixed> $data */
    public function updatePeriod(Institucion $institution, int $periodId, array $data): PeriodoEvaluacion
    {
        return DB::transaction(function () use ($institution, $periodId, $data): PeriodoEvaluacion {
            [$year, $period] = $this->lockOwnedPeriod($institution, $periodId);
            $this->assertYearEditable($year);
            if ($period->estado === 'cerrado') {
                throw new InstitutionalRuleViolation(
                    'Un período cerrado conserva el historial y no se puede editar.',
                    'El período ya está cerrado',
                    422,
                );
            }

            $this->assertPeriodDatesWithinYear($year, $data['fecha_inicio'], $data['fecha_fin']);
            $this->assertNoPeriodOverlap($year, $data['fecha_inicio'], $data['fecha_fin'], $period->id);
            $period->fill(Arr::only($data, [
                'tipo_periodo', 'nombre', 'numero_orden', 'fecha_inicio', 'fecha_fin',
            ]))->save();

            return $period->refresh();
        });
    }

    public function openPeriod(Institucion $institution, int $periodId): PeriodoEvaluacion
    {
        return DB::transaction(function () use ($institution, $periodId): PeriodoEvaluacion {
            [$year, $period] = $this->lockOwnedPeriod($institution, $periodId);

            if ($year->estado !== 'activo') {
                throw new InstitutionalRuleViolation(
                    'Activa primero el año escolar para abrir un período de notas.',
                    'El año escolar no está activo',
                    422,
                );
            }

            if ($period->estado !== 'pendiente') {
                throw new InstitutionalRuleViolation('Solo se pueden abrir períodos pendientes.', 'Sin cambios', 422);
            }

            if ($year->periodos()->where('estado', 'abierto')->exists()) {
                throw new InstitutionalRuleViolation(
                    'Cierra el período abierto antes de habilitar otro período de notas.',
                    'Ya existe un período abierto',
                    422,
                );
            }

            $period->update(['estado' => 'abierto', 'fecha_cierre_notas' => null]);

            return $period->refresh();
        });
    }

    public function closePeriod(Institucion $institution, int $periodId, User $actor): PeriodoEvaluacion
    {
        return DB::transaction(function () use ($institution, $periodId, $actor): PeriodoEvaluacion {
            [$year, $period] = $this->lockOwnedPeriod($institution, $periodId);

            if ($year->estado === 'cerrado') {
                throw new InstitutionalRuleViolation('El año escolar ya está cerrado.', 'El año escolar ya está cerrado', 422);
            }

            if ($period->estado !== 'abierto') {
                throw new InstitutionalRuleViolation('Solo se pueden cerrar períodos que estén abiertos.', 'Sin cambios', 422);
            }

            $before = $period->only(['estado', 'fecha_cierre_notas']);
            $period->update(['estado' => 'cerrado', 'fecha_cierre_notas' => now()]);
            $this->auditLogger->log(
                (int) $institution->id, (int) $actor->id, 'CIERRE_PERIODO_EVALUACION', 'periodos_evaluacion', (int) $period->id,
                $before, $period->fresh()->only(['estado', 'fecha_cierre_notas']),
            );
            $this->notifications->notifyMany(
                $this->notifications->institutionalUsers($institution, ['promotor_director', 'coordinador_academico', 'docente']),
                $institution, 'evaluacion', 'periodo_cerrado', 'alta',
                'Periodo de evaluación cerrado',
                'El periodo fue cerrado y la edición ordinaria de notas quedó bloqueada.',
                '/academica/calificaciones', ['periodo_id' => (int) $period->id],
            );

            return $period->refresh();
        });
    }

    /** @return array{0: AnioEscolar, 1: PeriodoEvaluacion} */
    private function lockOwnedPeriod(Institucion $institution, int $periodId): array
    {
        $yearId = PeriodoEvaluacion::query()
            ->whereHas('anioEscolar', fn ($query) => $query->where('institucion_id', $institution->id))
            ->whereKey($periodId)
            ->value('anio_escolar_id');

        abort_if($yearId === null, 404);
        Institucion::query()->lockForUpdate()->findOrFail($institution->id);
        $year = $institution->aniosEscolares()->lockForUpdate()->findOrFail($yearId);
        $period = $year->periodos()->lockForUpdate()->findOrFail($periodId);

        return [$year, $period];
    }

    private function assertYearEditable(AnioEscolar $year): void
    {
        if ($year->estado === 'cerrado') {
            throw new InstitutionalRuleViolation(
                'El año escolar está cerrado y ya no admite cambios ordinarios.',
                'El año escolar ya está cerrado',
                422,
            );
        }
    }

    private function assertPeriodDatesWithinYear(AnioEscolar $year, string $start, string $end): void
    {
        if ($start < $year->fecha_inicio->toDateString() || $end > $year->fecha_fin->toDateString()) {
            throw new InstitutionalRuleViolation(
                'Las fechas de cada período deben estar dentro del rango del año escolar.',
                'Fechas fuera del año escolar',
                422,
            );
        }
    }

    private function assertNoPeriodOverlap(
        AnioEscolar $year,
        string $start,
        string $end,
        ?int $ignorePeriodId = null,
    ): void {
        $overlap = $year->periodos()
            ->when($ignorePeriodId !== null, fn ($query) => $query->where('id', '!=', $ignorePeriodId))
            ->whereDate('fecha_inicio', '<=', $end)
            ->whereDate('fecha_fin', '>=', $start)
            ->exists();

        if ($overlap) {
            throw new InstitutionalRuleViolation(
                'El rango de fechas se cruza con otro período del mismo año escolar.',
                'Los períodos no pueden superponerse',
                422,
            );
        }
    }
}
