<?php

declare(strict_types=1);

namespace App\Services\Risk;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\AlertaRiesgoEstudiantil;
use App\Models\AnioEscolar;
use App\Models\Asistencia;
use App\Models\CalificacionCompetenciaPeriodo;
use App\Models\CuentaPorCobrar;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationCenterService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class RiskAlertService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationCenterService $notifications,
    ) {}

    /** @return array<string, mixed> */
    public function overview(Institucion $institution, AnioEscolar $year, array $filters = []): array
    {
        $this->assertActiveYear($institution, $year);
        $base = AlertaRiesgoEstudiantil::query()->forInstitution((int) $institution->id)
            ->forAnioEscolar((int) $year->id);
        $counts = (clone $base)->selectRaw('nivel_severidad, COUNT(*) AS aggregate')->groupBy('nivel_severidad')
            ->pluck('aggregate', 'nivel_severidad')->all();
        $alerts = (clone $base)->with([
            'matricula.estudiante:id,nombres,apellido_paterno,apellido_materno',
            'matricula.seccion:id,nombre,grado_id', 'matricula.seccion.grado:id,nombre,nivel_id',
            'matricula.seccion.grado.nivel:id,nombre', 'responsable:id,name',
        ])
            ->when(filled($filters['severidad'] ?? null), fn (Builder $q) => $q->where('nivel_severidad', $filters['severidad']))
            ->when(filled($filters['estado_atencion'] ?? null), fn (Builder $q) => $q->where('estado_atencion', $filters['estado_atencion']))
            ->when(filled($filters['tipo_riesgo'] ?? null), fn (Builder $q) => $q->where('tipo_riesgo', $filters['tipo_riesgo']))
            ->orderByRaw("CASE nivel_severidad WHEN 'critico' THEN 1 WHEN 'alto' THEN 2 WHEN 'medio' THEN 3 WHEN 'bajo' THEN 4 ELSE 5 END")
            ->orderByDesc('puntaje_riesgo')->orderByDesc('updated_at')->paginate(25)->withQueryString();

        return [
            'alerts' => $alerts,
            'counts' => array_replace(['critico' => 0, 'alto' => 0, 'medio' => 0, 'bajo' => 0], $counts),
            'responsables' => $this->eligibleResponsibleQuery($institution)
                ->orderBy('nombres')->get(['id', 'nombres', 'apellido_paterno']),
            'filters' => $filters,
            'year' => $year,
        ];
    }

    /** @return array{created:int,updated:int,checked:int} */
    public function scan(Institucion $institution, AnioEscolar $year, User $actor): array
    {
        return DB::transaction(function () use ($institution, $year, $actor): array {
            $lockedInstitution = $institution;
            $activeYear = $lockedInstitution->aniosEscolares()->where('estado', 'activo')->lockForUpdate()->findOrFail($year->id);
            $matriculaIds = Matricula::query()->forInstitution((int) $lockedInstitution->id)
                ->forAnioEscolar((int) $activeYear->id)->where('estado', 'matriculado')->orderBy('id')->pluck('id');
            if ($matriculaIds->isEmpty()) {
                $this->auditLogger->log(
                    (int) $lockedInstitution->id, (int) $actor->id, 'ANALISIS_RIESGO_EJECUTADO', 'anios_escolares',
                    (int) $activeYear->id, null, ['matriculas_analizadas' => 0, 'alertas_nuevas' => 0, 'alertas_actualizadas' => 0],
                );

                return ['created' => 0, 'updated' => 0, 'checked' => 0];
            }

            $attendance = Asistencia::query()->forInstitution((int) $lockedInstitution->id)
                ->forAnioEscolar((int) $activeYear->id)->whereIn('matricula_id', $matriculaIds)
                ->where('estado', 'falta_injustificada')
                ->selectRaw('matricula_id, COUNT(*) AS total, MIN(fecha) AS primera_fecha, MAX(fecha) AS ultima_fecha')
                ->groupBy('matricula_id')->get()->keyBy('matricula_id');

            $academic = CalificacionCompetenciaPeriodo::query()->forInstitution((int) $lockedInstitution->id)
                ->forAnioEscolar((int) $activeYear->id)->whereIn('matricula_id', $matriculaIds)
                ->where(fn (Builder $q) => $q->whereRaw('UPPER(nivel_logro_literal) = ?', ['C'])->orWhere('promedio_numerico', '<', 11))
                ->selectRaw("matricula_id, COUNT(*) AS total, SUM(CASE WHEN UPPER(nivel_logro_literal) = 'C' THEN 1 ELSE 0 END) AS total_c, SUM(CASE WHEN promedio_numerico < 11 THEN 1 ELSE 0 END) AS total_bajo, MIN(promedio_numerico) AS minimo")
                ->groupBy('matricula_id')->get()->keyBy('matricula_id');

            $finance = CuentaPorCobrar::query()->forInstitution((int) $lockedInstitution->id)
                ->forAnioEscolar((int) $activeYear->id)->whereIn('matricula_id', $matriculaIds)
                ->where(fn (Builder $q) => $q->where('estado', 'vencido')->orWhere(fn (Builder $pending) => $pending
                    ->where('saldo_pendiente', '>', 0)->where('fecha_vencimiento', '<', today()->toDateString())))
                ->selectRaw('matricula_id, COUNT(*) AS total, MIN(fecha_vencimiento) AS vencimiento_mas_antiguo, SUM(saldo_pendiente) AS saldo_total')
                ->groupBy('matricula_id')->get()->keyBy('matricula_id');

            $created = 0;
            $updated = 0;
            $priorityCreated = 0;
            $detectedRules = [];
            foreach ($matriculaIds as $matriculaId) {
                $id = (int) $matriculaId;
                $attendanceCount = (int) ($attendance->get($id)?->total ?? 0);
                if ($attendanceCount >= 3) {
                    $detectedRules[$id.':asistencia'] = true;
                    [$severity, $score] = match (true) {
                        $attendanceCount >= 8 => ['critico', 95],
                        $attendanceCount >= 5 => ['alto', 78],
                        default => ['medio', 58],
                    };
                    $this->storeRuleAlert($lockedInstitution, $id, 'asistencia', $severity, $score, [
                        'faltas_injustificadas' => $attendanceCount,
                        'primera_fecha' => $attendance->get($id)->primera_fecha,
                        'ultima_fecha' => $attendance->get($id)->ultima_fecha,
                        'umbral_regla' => 3,
                    ], $created, $updated, $priorityCreated);
                }

                $academicRow = $academic->get($id);
                $academicCount = (int) ($academicRow?->total ?? 0);
                if ($academicCount > 0) {
                    $detectedRules[$id.':academico'] = true;
                    [$severity, $score] = match (true) {
                        $academicCount >= 4 => ['critico', 94],
                        $academicCount >= 2 => ['alto', 78],
                        default => ['medio', 58],
                    };
                    $this->storeRuleAlert($lockedInstitution, $id, 'academico', $severity, $score, [
                        'competencias_en_riesgo' => $academicCount,
                        'calificaciones_c' => (int) $academicRow->total_c,
                        'promedios_menores_a_11' => (int) $academicRow->total_bajo,
                        'promedio_minimo' => $academicRow->minimo,
                        'umbral_literal' => 'C', 'umbral_numerico' => 11,
                    ], $created, $updated, $priorityCreated);
                }

                $financeRow = $finance->get($id);
                $overdueCount = (int) ($financeRow?->total ?? 0);
                if ($overdueCount > 0) {
                    $detectedRules[$id.':financiero_morosidad'] = true;
                    $oldestDate = $financeRow->vencimiento_mas_antiguo;
                    $daysOverdue = max(0, (int) today()->diffInDays($oldestDate, false) * -1);
                    [$severity, $score] = match (true) {
                        $daysOverdue >= 60 || $overdueCount >= 4 => ['critico', 96],
                        $daysOverdue >= 30 || $overdueCount >= 2 => ['alto', 80],
                        default => ['medio', 60],
                    };
                    $this->storeRuleAlert($lockedInstitution, $id, 'financiero_morosidad', $severity, $score, [
                        'cuotas_vencidas' => $overdueCount,
                        'vencimiento_mas_antiguo' => $oldestDate,
                        'dias_de_mora' => $daysOverdue,
                    ], $created, $updated, $priorityCreated);
                }
            }

            $activeRuleAlerts = AlertaRiesgoEstudiantil::query()->forInstitution((int) $lockedInstitution->id)
                ->forAnioEscolar((int) $activeYear->id)->where('origen_deteccion', 'regla_sistema')
                ->whereIn('estado_atencion', ['pendiente', 'en_seguimiento'])->lockForUpdate()->get();
            foreach ($activeRuleAlerts as $alert) {
                $key = $alert->matricula_id.':'.$alert->tipo_riesgo;
                if (isset($detectedRules[$key])) {
                    continue;
                }
                $factors = $alert->factores_detectados_json ?? [];
                $factors['cierre_automatico'] = [
                    'motivo' => 'La matrícula ya no cumple la condición de riesgo en el último escaneo.',
                    'resuelto_en' => now()->toIso8601String(),
                ];
                $alert->update(['estado_atencion' => 'resuelto', 'factores_detectados_json' => $factors]);
                $updated++;
            }

            if ($priorityCreated > 0) {
                $this->notifications->notifyMany(
                    $this->notifications->institutionalUsers($lockedInstitution, ['promotor_director', 'coordinador_academico']),
                    $lockedInstitution, 'alertas_riesgo', 'resumen_alertas_prioritarias', 'alta',
                    'El escaneo detectó alertas prioritarias',
                    "Se detectaron {$priorityCreated} alertas nuevas de severidad alta o crítica. Ingresa al panel para revisarlas.",
                    '/academica/alertas-riesgo', ['alertas_prioritarias' => $priorityCreated],
                );
            }

            $this->auditLogger->log(
                (int) $lockedInstitution->id, (int) $actor->id, 'ANALISIS_RIESGO_EJECUTADO', 'anios_escolares',
                (int) $activeYear->id, null, ['matriculas_analizadas' => $matriculaIds->count(), 'alertas_nuevas' => $created, 'alertas_actualizadas' => $updated],
            );

            return ['created' => $created, 'updated' => $updated, 'checked' => $matriculaIds->count()];
        });
    }

    public function update(Institucion $institution, AnioEscolar $year, int $alertId, array $data, User $actor): AlertaRiesgoEstudiantil
    {
        return DB::transaction(function () use ($institution, $year, $alertId, $data, $actor): AlertaRiesgoEstudiantil {
            $alert = AlertaRiesgoEstudiantil::query()->forInstitution((int) $institution->id)
                ->forAnioEscolar((int) $year->id)->lockForUpdate()->findOrFail($alertId);
            $responsibleId = array_key_exists('responsable_atencion_id', $data)
                ? ($data['responsable_atencion_id'] === null ? null : (int) $data['responsable_atencion_id'])
                : $alert->responsable_atencion_id;
            if ($responsibleId !== null && ! $this->eligibleResponsibleQuery($institution)->whereKey($responsibleId)->exists()) {
                throw new InstitutionalRuleViolation('El responsable debe ser un usuario activo de la institución.', 'Responsable fuera de institución', 422);
            }

            $current = $alert->estado_atencion;
            $next = (string) $data['estado_atencion'];
            $allowed = $current === $next || match ($current) {
                'pendiente' => $next === 'en_seguimiento',
                'en_seguimiento' => $next === 'resuelto',
                default => false,
            };
            if (! $allowed) {
                throw new InstitutionalRuleViolation('Las alertas avanzan de pendiente a seguimiento y luego a resuelto.', 'Cambio de estado no permitido', 422);
            }

            $before = ['estado_atencion' => $current, 'responsable_atencion_id' => $alert->responsable_atencion_id];
            $alert->update(['estado_atencion' => $next, 'responsable_atencion_id' => $responsibleId]);
            $this->auditLogger->log(
                (int) $institution->id, (int) $actor->id, 'ACTUALIZACION_ALERTA_RIESGO', 'alertas_riesgo_estudiantil', (int) $alert->id,
                $before, ['estado_atencion' => $alert->estado_atencion, 'responsable_atencion_id' => $alert->responsable_atencion_id],
            );

            return $alert->load(['matricula.estudiante', 'matricula.seccion.grado.nivel', 'responsable:id,name']);
        });
    }

    private function storeRuleAlert(
        Institucion $institution,
        int $matriculaId,
        string $type,
        string $severity,
        int $score,
        array $factors,
        int &$created,
        int &$updated,
        int &$priorityCreated,
    ): void {
        $alert = AlertaRiesgoEstudiantil::query()->where('matricula_id', $matriculaId)
            ->where('tipo_riesgo', $type)->where('origen_deteccion', 'regla_sistema')->lockForUpdate()->first();
        $isNew = $alert === null;
        $alert ??= new AlertaRiesgoEstudiantil([
            'matricula_id' => $matriculaId, 'tipo_riesgo' => $type, 'origen_deteccion' => 'regla_sistema',
            'estado_atencion' => 'pendiente',
        ]);
        if (! $isNew && $alert->estado_atencion === 'resuelto') {
            $alert->estado_atencion = 'pendiente';
        }
        $alert->fill([
            'nivel_severidad' => $severity,
            'puntaje_riesgo' => $score,
            'factores_detectados_json' => ['reglas' => $factors, 'analizado_en' => now()->toIso8601String()],
        ])->save();

        $isNew ? $created++ : $updated++;
        if ($isNew && in_array($severity, ['alto', 'critico'], true)) {
            $priorityCreated++;
        }
    }

    private function eligibleResponsibleQuery(Institucion $institution): Builder
    {
        return User::query()->where('institucion_id', $institution->id)->where('estado', 'activo')
            ->where(function (Builder $query) use ($institution): void {
                $query->whereHas('roles', fn (Builder $roles) => $roles->where('institucion_id', $institution->id)
                    ->whereIn('name', ['promotor_director', 'coordinador_academico', 'docente']))
                    ->orWhereHas('personalInstitucional.sede', fn (Builder $site) => $site->where('institucion_id', $institution->id));
            });
    }
    private function assertActiveYear(Institucion $institution, AnioEscolar $year): void
    {
        abort_unless((int) $year->institucion_id === (int) $institution->id && $year->estado === 'activo', 422,
            'El panel de alertas usa únicamente el año escolar activo de la institución.');
    }
}
