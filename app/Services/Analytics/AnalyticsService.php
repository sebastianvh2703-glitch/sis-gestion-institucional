<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use App\Models\User;
use App\Services\Institutional\PlanFeatureAccess;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AnalyticsService
{
    public function __construct(private readonly PlanFeatureAccess $planFeatures) {}

    /** @return array<string, mixed> */
    public function filterOptions(
        Institucion $institution,
        array $filters,
        ?Sede $activeSite,
        ?AnioEscolar $activeYear,
    ): array {
        $scope = $this->normalizeFilters($institution, $filters, $activeSite, $activeYear);
        $sites = DB::table('sedes')->where('institucion_id', $institution->id)->whereNull('deleted_at')
            ->where('activo', true)->orderBy('nombre')->get(['id', 'nombre']);
        $years = DB::table('anios_escolares')->where('institucion_id', $institution->id)
            ->orderByDesc('anio')->get(['id', 'anio', 'nombre', 'estado']);
        $periods = DB::table('periodos_evaluacion as p')
            ->join('anios_escolares as y', 'y.id', '=', 'p.anio_escolar_id')
            ->where('y.institucion_id', $institution->id)->orderBy('y.anio')->orderBy('p.numero_orden')
            ->get(['p.id', 'p.anio_escolar_id', 'p.nombre', 'p.numero_orden']);
        $levels = DB::table('niveles_educativos as n')->join('sedes as site', 'site.id', '=', 'n.sede_id')
            ->where('site.institucion_id', $institution->id)->whereNull('site.deleted_at')
            ->orderBy('site.nombre')->orderBy('n.nombre')
            ->get(['n.id', 'n.nombre', 'site.id as sede_id', 'site.nombre as sede_nombre'])
            ->map(static fn (object $level): array => [
                'id' => (int) $level->id,
                'sede_id' => (int) $level->sede_id,
                'label' => $level->nombre.' · '.$level->sede_nombre,
            ])->all();

        return [
            'selected' => [
                'sede_id' => $scope['site_id'],
                'anio_escolar_id' => $scope['year_id'],
                'periodo_id' => $scope['period_id'],
                'nivel_id' => $scope['level_id'],
            ],
            'sites' => $sites->map(static fn (object $site): array => ['id' => (int) $site->id, 'name' => $site->nombre])->all(),
            'years' => $years->map(static fn (object $year): array => [
                'id' => (int) $year->id,
                'year' => (int) $year->anio,
                'name' => $year->nombre,
                'state' => $year->estado,
            ])->all(),
            'periods' => $periods->map(static fn (object $period): array => [
                'id' => (int) $period->id,
                'year_id' => (int) $period->anio_escolar_id,
                'name' => $period->nombre,
                'order' => (int) $period->numero_orden,
            ])->all(),
            'levels' => $levels,
        ];
    }

    /** @return array<string, mixed> */
    public function dashboard(
        Institucion $institution,
        array $filters,
        ?Sede $activeSite,
        ?AnioEscolar $activeYear,
        User $actor,
    ): array {
        $scope = $this->normalizeFilters($institution, $filters, $activeSite, $activeYear);
        $subscription = $this->planFeatures->currentSubscription($institution);
        $canViewRisk = (bool) $actor->es_superadmin
            || $this->planFeatures->allowsFromSubscription($subscription, 'alertas_riesgo');

        if ($scope['empty_state'] ?? false) {
            return [
                'filters' => $scope,
                'plan' => ['slug' => $subscription?->plan?->slug, 'name' => $subscription?->plan?->nombre, 'risk_enabled' => $canViewRisk],
                'academic' => ['distribution' => array_map(fn (string $label): array => ['label' => $label, 'count' => 0], ['AD', 'A', 'B', 'C', 'Sin dato']), 'results_count' => 0, 'evolution' => [], 'critical_areas' => []],
                'attendance' => ['summary' => ['total' => 0, 'present' => 0, 'late' => 0, 'unjustified_absence' => 0, 'justified_absence' => 0, 'present_rate' => 0.0, 'late_rate' => 0.0, 'unjustified_absence_rate' => 0.0], 'monthly' => [], 'sections' => []],
                'finance' => ['summary' => ['projected' => '0.00', 'collected' => '0.00', 'overdue' => '0.00', 'overdue_rate' => 0.0, 'expenses' => '0.00', 'net' => '0.00', 'issued_count' => 0, 'overdue_count' => 0, 'expenses_scope' => 'sede', 'net_scoped' => $scope['level_id'] === null], 'aging' => [], 'by_level' => []],
                'commitment' => ['occupancy' => [], 'agenda_signatures' => ['total' => 0, 'signed' => 0, 'pending' => 0, 'rate' => 0.0], 'risk' => ['available' => $canViewRisk, 'severities' => [], 'total' => $canViewRisk ? 0 : null]],
            ];
        }

        return [
            'filters' => $scope,
            'plan' => [
                'slug' => $subscription?->plan?->slug,
                'name' => $subscription?->plan?->nombre,
                'risk_enabled' => $canViewRisk,
            ],
            'academic' => $this->academic($scope),
            'attendance' => $this->attendance($scope),
            'finance' => $this->finance($scope),
            'commitment' => $this->commitment($scope, $canViewRisk),
        ];
    }

    /** @param array<string, mixed> $dashboard */
    public function exportCsv(array $dashboard): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new HttpException(500, 'No fue posible preparar la exportación.');
        }

        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['Bloque', 'Indicador', 'Categoría', 'Valor'], ',', '"', '\\');
        $rows = [];

        foreach ($dashboard['academic']['distribution'] as $item) {
            $rows[] = ['Rendimiento académico', 'Distribución de logros', $item['label'], $item['count']];
        }
        foreach ($dashboard['academic']['evolution'] as $item) {
            $rows[] = ['Rendimiento académico', 'En inicio / menor a 11', $item['period'], $item['critical_rate'].'%'];
        }
        foreach ($dashboard['academic']['critical_areas'] as $item) {
            $rows[] = ['Rendimiento académico', 'Área crítica', $item['level'].' · '.$item['area'], $item['critical_rate'].'%'];
        }
        foreach ($dashboard['attendance']['monthly'] as $item) {
            $rows[] = ['Asistencia y puntualidad', 'Registros por mes', $item['month'], $item['total']];
        }
        foreach ($dashboard['attendance']['sections'] as $item) {
            $rows[] = ['Asistencia y puntualidad', 'Ausentismo por sección', $item['section'], $item['absence_rate'].'%'];
        }
        foreach ($dashboard['finance']['aging'] as $item) {
            $rows[] = ['Salud financiera', 'Antigüedad de deuda', $item['bucket'], $item['amount']];
        }
        foreach ($dashboard['finance']['by_level'] as $item) {
            $rows[] = ['Salud financiera', 'Morosidad por grado', $item['level'].' · '.$item['grade'], $item['delinquency_rate'].'%'];
        }
        foreach ($dashboard['commitment']['occupancy'] as $item) {
            $rows[] = ['Matrícula y compromiso', 'Ocupación / vacantes', $item['level'].' · '.$item['grade'].' · '.$item['section'], $item['occupied'].'/'.$item['capacity'].' ('.$item['vacancies'].' libres)'];
        }
        if ($dashboard['commitment']['risk']['available']) {
            foreach ($dashboard['commitment']['risk']['severities'] as $item) {
                $rows[] = ['Riesgo estudiantil', 'Alertas', $item['severity'], $item['count']];
            }
        }

        foreach ($rows as $row) {
            fputcsv($stream, array_map($this->safeCsvCell(...), $row), ',', '"', '\\');
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv === false ? "\xEF\xBB\xBF" : $csv;
    }

    /** @return array<string, mixed> */
    private function normalizeFilters(
        Institucion $institution,
        array $filters,
        ?Sede $activeSite,
        ?AnioEscolar $activeYear,
    ): array {
        $requestedYearId = $this->optionalInt($filters, 'anio_escolar_id');
        $yearId = $requestedYearId;
        if ($yearId === null) {
            $yearId = $activeYear && (int) $activeYear->institucion_id === (int) $institution->id
                ? (int) $activeYear->id
                : DB::table('anios_escolares')->where('institucion_id', $institution->id)->orderByDesc('anio')->value('id');
        }

        $siteId = array_key_exists('sede_id', $filters)
            ? $this->optionalInt($filters, 'sede_id')
            : (($activeSite && (int) $activeSite->institucion_id === (int) $institution->id) ? (int) $activeSite->id : null);
        if ($siteId !== null) {
            $siteExists = DB::table('sedes')->where('id', $siteId)->where('institucion_id', $institution->id)
                ->whereNull('deleted_at')->exists();
            abort_unless($siteExists, 403, 'La sede no pertenece a la institución activa.');
        }

        $levelId = $this->optionalInt($filters, 'nivel_id');
        if ($levelId !== null) {
            $levelQuery = DB::table('niveles_educativos as n')->join('sedes as site', 'site.id', '=', 'n.sede_id')
                ->where('n.id', $levelId)->where('site.institucion_id', $institution->id)->whereNull('site.deleted_at');
            if ($siteId !== null) {
                $levelQuery->where('site.id', $siteId);
            }
            abort_unless($levelQuery->exists(), 403, 'El nivel no pertenece al contexto institucional seleccionado.');
        }

        $year = $yearId === null ? null : DB::table('anios_escolares')->where('institucion_id', $institution->id)->where('id', $yearId)->first();
        if ($year === null) {
            abort_if($requestedYearId !== null, 403, 'El año escolar no pertenece a la institución activa.');

            return [
                'institution_id' => (int) $institution->id,
                'site_id' => $siteId,
                'year_id' => null,
                'year' => null,
                'year_name' => null,
                'year_start' => null,
                'year_end' => null,
                'period_id' => null,
                'period_name' => null,
                'period_start' => null,
                'period_end' => null,
                'level_id' => $levelId,
                'empty_state' => true,
            ];
        }

        $periodId = $this->optionalInt($filters, 'periodo_id');
        $period = null;
        if ($periodId !== null) {
            $period = DB::table('periodos_evaluacion')->where('id', $periodId)->where('anio_escolar_id', $yearId)->first();
            abort_unless($period, 403, 'El período no pertenece al año escolar activo.');
        }

        return [
            'institution_id' => (int) $institution->id,
            'site_id' => $siteId,
            'year_id' => (int) $yearId,
            'year' => (int) $year->anio,
            'year_name' => $year->nombre,
            'year_start' => (string) $year->fecha_inicio,
            'year_end' => (string) $year->fecha_fin,
            'period_id' => $periodId,
            'period_name' => $period->nombre ?? null,
            'period_start' => $period->fecha_inicio ?? null,
            'period_end' => $period->fecha_fin ?? null,
            'level_id' => $levelId,
        ];
    }
    private function optionalInt(array $filters, string $key): ?int
    {
        if (! array_key_exists($key, $filters) || $filters[$key] === null || $filters[$key] === '') {
            return null;
        }

        return (int) $filters[$key];
    }

    private function academicBase(array $filters): Builder
    {
        return DB::table('calificaciones_competencia_periodo as ccp')
            ->join('matriculas as m', 'm.id', '=', 'ccp.matricula_id')
            ->join('estudiantes as est', 'est.id', '=', 'm.estudiante_id')
            ->join('secciones as sec', 'sec.id', '=', 'm.seccion_id')
            ->join('grados as g', 'g.id', '=', 'sec.grado_id')
            ->join('niveles_educativos as n', 'n.id', '=', 'g.nivel_id')
            ->join('sedes as site', 'site.id', '=', 'n.sede_id')
            ->join('periodos_evaluacion as p', 'p.id', '=', 'ccp.periodo_id')
            ->join('competencias as comp', 'comp.id', '=', 'ccp.competencia_id')
            ->join('areas_curriculares as area', 'area.id', '=', 'comp.area_id')
            ->where('est.institucion_id', $filters['institution_id'])
            ->where('site.institucion_id', $filters['institution_id'])
            ->where('m.anio_escolar_id', $filters['year_id'])
            ->where('p.anio_escolar_id', $filters['year_id'])
            ->whereNull('m.deleted_at')
            ->when($filters['site_id'] !== null, fn (Builder $q) => $q->where('site.id', $filters['site_id']))
            ->when($filters['period_id'] !== null, fn (Builder $q) => $q->where('p.id', $filters['period_id']))
            ->when($filters['level_id'] !== null, fn (Builder $q) => $q->where('n.id', $filters['level_id']));
    }

    /** @return array<string, mixed> */
    private function academic(array $filters): array
    {
        $category = "CASE WHEN UPPER(COALESCE(ccp.nivel_logro_literal, '')) = 'AD' OR (ccp.nivel_logro_literal IS NULL AND ccp.promedio_numerico >= 18) THEN 'AD' "
            ."WHEN UPPER(COALESCE(ccp.nivel_logro_literal, '')) = 'A' OR (ccp.nivel_logro_literal IS NULL AND ccp.promedio_numerico >= 14) THEN 'A' "
            ."WHEN UPPER(COALESCE(ccp.nivel_logro_literal, '')) = 'B' OR (ccp.nivel_logro_literal IS NULL AND ccp.promedio_numerico >= 11) THEN 'B' "
            ."WHEN UPPER(COALESCE(ccp.nivel_logro_literal, '')) = 'C' OR (ccp.nivel_logro_literal IS NULL AND ccp.promedio_numerico < 11) THEN 'C' ELSE 'Sin dato' END";
        $critical = "CASE WHEN UPPER(COALESCE(ccp.nivel_logro_literal, '')) = 'C' OR (ccp.nivel_logro_literal IS NULL AND ccp.promedio_numerico < 11) THEN 1 ELSE 0 END";
        $distributionRows = $this->academicBase($filters)->selectRaw($category.' as logro, COUNT(ccp.id) as total')
            ->groupBy('logro')->get()->keyBy('logro');
        $distribution = collect(['AD', 'A', 'B', 'C', 'Sin dato'])->map(static fn (string $label): array => [
            'label' => $label,
            'count' => (int) ($distributionRows->get($label)->total ?? 0),
        ])->all();

        $evolution = $this->academicBase($filters)->selectRaw(
            'p.id, p.nombre as periodo, p.numero_orden, COUNT(ccp.id) as total, SUM('.$critical.') as critical_total',
        )->groupBy('p.id', 'p.nombre', 'p.numero_orden')->orderBy('p.numero_orden')->get()->map(static function (object $row): array {
            $total = (int) $row->total;

            return [
                'period_id' => (int) $row->id,
                'period' => $row->periodo,
                'total' => $total,
                'critical' => (int) $row->critical_total,
                'critical_rate' => $total > 0 ? round(((int) $row->critical_total / $total) * 100, 1) : 0.0,
            ];
        })->all();

        $criticalAreas = $this->academicBase($filters)->selectRaw(
            'area.id as area_id, area.nombre as area, n.nombre as level, COUNT(ccp.id) as total, SUM('.$critical.') as critical_total',
        )->groupBy('area.id', 'area.nombre', 'n.nombre')->get()->map(static function (object $row): array {
            $total = (int) $row->total;

            return [
                'area_id' => (int) $row->area_id,
                'area' => $row->area,
                'level' => $row->level,
                'total' => $total,
                'critical' => (int) $row->critical_total,
                'critical_rate' => $total > 0 ? round(((int) $row->critical_total / $total) * 100, 1) : 0.0,
            ];
        })->all();
        usort($criticalAreas, static fn (array $a, array $b): int => ($b['critical_rate'] <=> $a['critical_rate']) ?: strcmp($a['area'], $b['area']));

        return [
            'distribution' => $distribution,
            'results_count' => array_sum(array_column($distribution, 'count')),
            'evolution' => $evolution,
            'critical_areas' => array_slice($criticalAreas, 0, 8),
        ];
    }

    private function attendanceBase(array $filters): Builder
    {
        $query = DB::table('asistencias as at')
            ->join('matriculas as m', 'm.id', '=', 'at.matricula_id')
            ->join('estudiantes as est', 'est.id', '=', 'm.estudiante_id')
            ->join('secciones as sec', 'sec.id', '=', 'm.seccion_id')
            ->join('grados as g', 'g.id', '=', 'sec.grado_id')
            ->join('niveles_educativos as n', 'n.id', '=', 'g.nivel_id')
            ->join('sedes as site', 'site.id', '=', 'n.sede_id')
            ->where('est.institucion_id', $filters['institution_id'])
            ->where('site.institucion_id', $filters['institution_id'])
            ->where('m.anio_escolar_id', $filters['year_id'])->whereNull('m.deleted_at')
            ->when($filters['site_id'] !== null, fn (Builder $q) => $q->where('site.id', $filters['site_id']))
            ->when($filters['level_id'] !== null, fn (Builder $q) => $q->where('n.id', $filters['level_id']));
        if ($filters['period_start'] !== null) {
            $query->whereBetween('at.fecha', [$filters['period_start'], $filters['period_end']]);
        }

        return $query;
    }

    /** @return array<string, mixed> */
    private function attendance(array $filters): array
    {
        $totals = $this->attendanceBase($filters)->selectRaw(
            "COUNT(at.id) as total, SUM(CASE WHEN at.estado = 'presente' THEN 1 ELSE 0 END) as present_total, "
            ."SUM(CASE WHEN at.estado IN ('tardanza_injustificada', 'tardanza_justificada') THEN 1 ELSE 0 END) as late_total, "
            ."SUM(CASE WHEN at.estado = 'falta_injustificada' THEN 1 ELSE 0 END) as absent_total, "
            ."SUM(CASE WHEN at.estado = 'falta_justificada' THEN 1 ELSE 0 END) as justified_total",
        )->first();
        $total = (int) ($totals->total ?? 0);
        $monthly = $this->attendanceBase($filters)->selectRaw(
            "substr(at.fecha, 1, 7) as month_key, COUNT(at.id) as total, "
            ."SUM(CASE WHEN at.estado = 'presente' THEN 1 ELSE 0 END) as present_total, "
            ."SUM(CASE WHEN at.estado IN ('tardanza_injustificada', 'tardanza_justificada') THEN 1 ELSE 0 END) as late_total, "
            ."SUM(CASE WHEN at.estado = 'falta_injustificada' THEN 1 ELSE 0 END) as absent_total",
        )->groupBy('month_key')->orderBy('month_key')->get()->map(static fn (object $row): array => [
            'month' => $row->month_key,
            'total' => (int) $row->total,
            'present' => (int) $row->present_total,
            'late' => (int) $row->late_total,
            'unjustified_absence' => (int) $row->absent_total,
        ])->all();
        $sections = $this->attendanceBase($filters)->selectRaw(
            'sec.id as section_id, n.nombre as level, g.nombre as grade, sec.nombre as section, COUNT(at.id) as total, '
            ."SUM(CASE WHEN at.estado = 'falta_injustificada' THEN 1 ELSE 0 END) as absent_total",
        )->groupBy('sec.id', 'n.nombre', 'g.nombre', 'sec.nombre')->get()->map(static function (object $row): array {
            $count = (int) $row->total;

            return [
                'section_id' => (int) $row->section_id,
                'level' => $row->level,
                'grade' => $row->grade,
                'section' => $row->section,
                'total' => $count,
                'unjustified_absences' => (int) $row->absent_total,
                'absence_rate' => $count > 0 ? round(((int) $row->absent_total / $count) * 100, 1) : 0.0,
            ];
        })->all();
        usort($sections, static fn (array $a, array $b): int => ($b['absence_rate'] <=> $a['absence_rate']) ?: strcmp($a['section'], $b['section']));

        return [
            'summary' => [
                'total' => $total,
                'present' => (int) ($totals->present_total ?? 0),
                'late' => (int) ($totals->late_total ?? 0),
                'unjustified_absence' => (int) ($totals->absent_total ?? 0),
                'justified_absence' => (int) ($totals->justified_total ?? 0),
                'present_rate' => $total > 0 ? round(((int) $totals->present_total / $total) * 100, 1) : 0.0,
                'late_rate' => $total > 0 ? round(((int) $totals->late_total / $total) * 100, 1) : 0.0,
                'unjustified_absence_rate' => $total > 0 ? round(((int) $totals->absent_total / $total) * 100, 1) : 0.0,
            ],
            'monthly' => $monthly,
            'sections' => array_slice($sections, 0, 8),
        ];
    }

    private function accountBase(array $filters): Builder
    {
        $query = DB::table('cuentas_por_cobrar as cxc')
            ->join('matriculas as m', 'm.id', '=', 'cxc.matricula_id')
            ->join('estudiantes as est', 'est.id', '=', 'm.estudiante_id')
            ->join('secciones as sec', 'sec.id', '=', 'm.seccion_id')
            ->join('grados as g', 'g.id', '=', 'sec.grado_id')
            ->join('niveles_educativos as n', 'n.id', '=', 'g.nivel_id')
            ->join('sedes as site', 'site.id', '=', 'n.sede_id')
            ->where('est.institucion_id', $filters['institution_id'])
            ->where('site.institucion_id', $filters['institution_id'])
            ->where('m.anio_escolar_id', $filters['year_id'])->whereNull('m.deleted_at')
            ->where('cxc.estado', '<>', 'anulado')
            ->when($filters['site_id'] !== null, fn (Builder $q) => $q->where('site.id', $filters['site_id']))
            ->when($filters['level_id'] !== null, fn (Builder $q) => $q->where('n.id', $filters['level_id']));
        if ($filters['period_start'] !== null) {
            $query->whereBetween('cxc.fecha_vencimiento', [$filters['period_start'], $filters['period_end']]);
        }

        return $query;
    }

    /** @return array<string, mixed> */
    private function finance(array $filters): array
    {
        $asOfDate = CarbonImmutable::today();
        $asOf = $asOfDate->toDateString();
        $date30 = $asOfDate->subDays(30)->toDateString();
        $date60 = $asOfDate->subDays(60)->toDateString();
        $date90 = $asOfDate->subDays(90)->toDateString();
        $accounts = $this->accountBase($filters);
        $summary = (clone $accounts)->selectRaw(
            "COALESCE(SUM(cxc.monto_total), 0) as projected, "
            ."COALESCE(SUM(CASE WHEN cxc.saldo_pendiente > 0 AND cxc.fecha_vencimiento < ? THEN cxc.saldo_pendiente ELSE 0 END), 0) as overdue, "
            ."SUM(CASE WHEN cxc.saldo_pendiente > 0 AND cxc.fecha_vencimiento < ? THEN 1 ELSE 0 END) as overdue_count, COUNT(cxc.id) as issued_count",
            [$asOf, $asOf],
        )->first();
        $aging = (clone $accounts)->where('cxc.saldo_pendiente', '>', 0)->where('cxc.fecha_vencimiento', '<', $asOf)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN cxc.fecha_vencimiento >= ? THEN cxc.saldo_pendiente ELSE 0 END), 0) as d0, '
                .'COALESCE(SUM(CASE WHEN cxc.fecha_vencimiento < ? AND cxc.fecha_vencimiento >= ? THEN cxc.saldo_pendiente ELSE 0 END), 0) as d31, '
                .'COALESCE(SUM(CASE WHEN cxc.fecha_vencimiento < ? AND cxc.fecha_vencimiento >= ? THEN cxc.saldo_pendiente ELSE 0 END), 0) as d61, '
                .'COALESCE(SUM(CASE WHEN cxc.fecha_vencimiento < ? THEN cxc.saldo_pendiente ELSE 0 END), 0) as d90',
                [$date30, $date30, $date60, $date60, $date90, $date90],
            )->first();
        $byLevel = (clone $accounts)->selectRaw(
            'n.id as level_id, n.nombre as level, g.nombre as grade, COUNT(cxc.id) as issued, '
            ."SUM(CASE WHEN cxc.saldo_pendiente > 0 AND cxc.fecha_vencimiento < ? THEN 1 ELSE 0 END) as overdue_count, "
            .'COALESCE(SUM(cxc.saldo_pendiente), 0) as balance',
            [$asOf],
        )->groupBy('n.id', 'n.nombre', 'g.id', 'g.nombre')->get()->map(function (object $row): array {
            $issued = (int) $row->issued;

            return [
                'level_id' => (int) $row->level_id,
                'level' => $row->level,
                'grade' => $row->grade,
                'issued' => $issued,
                'overdue' => (int) $row->overdue_count,
                'balance' => $this->formatMoney($row->balance),
                'delinquency_rate' => $issued > 0 ? round(((int) $row->overdue_count / $issued) * 100, 1) : 0.0,
            ];
        })->all();

        $payments = DB::table('pagos_recibos as pay')
            ->join('sedes as payment_site', 'payment_site.id', '=', 'pay.sede_id')
            ->join('pago_detalles as pd', 'pd.pago_id', '=', 'pay.id')
            ->join('cuentas_por_cobrar as cxc', 'cxc.id', '=', 'pd.cuenta_por_cobrar_id')
            ->join('matriculas as m', 'm.id', '=', 'cxc.matricula_id')
            ->join('estudiantes as est', 'est.id', '=', 'm.estudiante_id')
            ->join('secciones as sec', 'sec.id', '=', 'm.seccion_id')
            ->join('grados as g', 'g.id', '=', 'sec.grado_id')
            ->join('niveles_educativos as n', 'n.id', '=', 'g.nivel_id')
            ->join('sedes as student_site', 'student_site.id', '=', 'n.sede_id')
            ->where('pay.estado', 'procesado')->where('m.anio_escolar_id', $filters['year_id'])
            ->where('est.institucion_id', $filters['institution_id'])
            ->where('payment_site.institucion_id', $filters['institution_id'])
            ->where('student_site.institucion_id', $filters['institution_id'])
            ->whereNull('m.deleted_at')
            ->when($filters['site_id'] !== null, fn (Builder $q) => $q->where('student_site.id', $filters['site_id'])->where('payment_site.id', $filters['site_id']))
            ->when($filters['level_id'] !== null, fn (Builder $q) => $q->where('n.id', $filters['level_id']));
        $paymentStart = $filters['period_start'] ?? $filters['year_start'];
        $paymentEnd = $filters['period_end'] ?? $filters['year_end'];
        $paymentTotal = (clone $payments)->whereBetween('pay.fecha_pago', [$paymentStart.' 00:00:00', $paymentEnd.' 23:59:59'])
            ->sum('pd.monto_aplicado');

        $expenses = DB::table('proveedores_egresos as expense')->join('sedes as expense_site', 'expense_site.id', '=', 'expense.sede_id')
            ->where('expense_site.institucion_id', $filters['institution_id'])
            ->whereBetween('expense.fecha_egreso', [$filters['period_start'] ?? $filters['year_start'], $filters['period_end'] ?? $filters['year_end']])
            ->when($filters['site_id'] !== null, fn (Builder $q) => $q->where('expense_site.id', $filters['site_id']))
            ->sum('expense.monto');

        $collectedCents = $this->decimalToCents($paymentTotal);
        $expenseCents = $this->decimalToCents($expenses);
        $projected = $this->formatMoney($summary->projected ?? 0);
        $overdue = $this->formatMoney($summary->overdue ?? 0);

        return [
            'summary' => [
                'projected' => $projected,
                'collected' => $this->formatCents($collectedCents),
                'overdue' => $overdue,
                'overdue_rate' => (int) ($summary->issued_count ?? 0) > 0
                    ? round(((int) $summary->overdue_count / (int) $summary->issued_count) * 100, 1) : 0.0,
                'expenses' => $this->formatCents($expenseCents),
                'net' => $this->formatCents($collectedCents - $expenseCents),
                'issued_count' => (int) ($summary->issued_count ?? 0),
                'overdue_count' => (int) ($summary->overdue_count ?? 0),
                'expenses_scope' => 'sede',
                'net_scoped' => $filters['level_id'] === null,
            ],
            'aging' => [
                ['bucket' => '0–30 días', 'amount' => $this->formatMoney($aging->d0 ?? 0)],
                ['bucket' => '31–60 días', 'amount' => $this->formatMoney($aging->d31 ?? 0)],
                ['bucket' => '61–90 días', 'amount' => $this->formatMoney($aging->d61 ?? 0)],
                ['bucket' => 'Más de 90 días', 'amount' => $this->formatMoney($aging->d90 ?? 0)],
            ],
            'by_level' => $byLevel,
        ];
    }

    /** @return array<string, mixed> */
    private function commitment(array $filters, bool $canViewRisk): array
    {
        $occupancy = DB::table('secciones as sec')
            ->join('grados as g', 'g.id', '=', 'sec.grado_id')
            ->join('niveles_educativos as n', 'n.id', '=', 'g.nivel_id')
            ->join('sedes as site', 'site.id', '=', 'n.sede_id')
            ->leftJoin('matriculas as m', function ($join) use ($filters): void {
                $join->on('m.seccion_id', '=', 'sec.id')->where('m.anio_escolar_id', '=', $filters['year_id'])
                    ->where('m.estado', '=', 'matriculado')->whereNull('m.deleted_at');
            })
            ->where('sec.anio_escolar_id', $filters['year_id'])->where('site.institucion_id', $filters['institution_id'])
            ->whereNull('site.deleted_at')
            ->when($filters['site_id'] !== null, fn (Builder $q) => $q->where('site.id', $filters['site_id']))
            ->when($filters['level_id'] !== null, fn (Builder $q) => $q->where('n.id', $filters['level_id']))
            ->selectRaw('sec.id as section_id, n.nombre as level, g.nombre as grade, sec.nombre as section, sec.aforo_maximo as capacity, COUNT(m.id) as occupied')
            ->groupBy('sec.id', 'n.nombre', 'g.nombre', 'sec.nombre', 'sec.aforo_maximo')
            ->orderBy('n.nombre')->orderBy('g.orden')->orderBy('sec.nombre')->get()
            ->map(static function (object $row): array {
                $capacity = (int) $row->capacity;
                $occupied = (int) $row->occupied;

                return [
                    'section_id' => (int) $row->section_id,
                    'level' => $row->level,
                    'grade' => $row->grade,
                    'section' => $row->section,
                    'capacity' => $capacity,
                    'occupied' => $occupied,
                    'vacancies' => max(0, $capacity - $occupied),
                    'occupancy_rate' => $capacity > 0 ? round(($occupied / $capacity) * 100, 1) : 0.0,
                ];
            })->all();

        $agenda = DB::table('agenda_eventos_incidencias as event')
            ->join('matriculas as m', 'm.id', '=', 'event.matricula_id')
            ->join('estudiantes as est', 'est.id', '=', 'm.estudiante_id')
            ->join('secciones as sec', 'sec.id', '=', 'm.seccion_id')
            ->join('grados as g', 'g.id', '=', 'sec.grado_id')
            ->join('niveles_educativos as n', 'n.id', '=', 'g.nivel_id')
            ->join('sedes as site', 'site.id', '=', 'n.sede_id')
            ->where('est.institucion_id', $filters['institution_id'])->where('site.institucion_id', $filters['institution_id'])
            ->where('m.anio_escolar_id', $filters['year_id'])->whereNull('m.deleted_at')
            ->where('event.requiere_firma_padre', true)
            ->when($filters['site_id'] !== null, fn (Builder $q) => $q->where('site.id', $filters['site_id']))
            ->when($filters['level_id'] !== null, fn (Builder $q) => $q->where('n.id', $filters['level_id']));
        if ($filters['period_start'] !== null) {
            $agenda->whereBetween('event.fecha_evento', [$filters['period_start'], $filters['period_end']]);
        }
        $agenda = $agenda->selectRaw('COUNT(event.id) as total, SUM(CASE WHEN event.fecha_firma_lectura IS NOT NULL THEN 1 ELSE 0 END) as signed')->first();
        $signatures = (int) ($agenda->total ?? 0);
        $signed = (int) ($agenda->signed ?? 0);

        $riskSeverity = collect();
        if ($canViewRisk) {
            $riskSeverity = DB::table('alertas_riesgo_estudiantil as alert')
                ->join('matriculas as m', 'm.id', '=', 'alert.matricula_id')
                ->join('estudiantes as est', 'est.id', '=', 'm.estudiante_id')
                ->join('secciones as sec', 'sec.id', '=', 'm.seccion_id')
                ->join('grados as g', 'g.id', '=', 'sec.grado_id')
                ->join('niveles_educativos as n', 'n.id', '=', 'g.nivel_id')
                ->join('sedes as site', 'site.id', '=', 'n.sede_id')
                ->where('est.institucion_id', $filters['institution_id'])->where('site.institucion_id', $filters['institution_id'])
                ->where('m.anio_escolar_id', $filters['year_id'])->whereNull('m.deleted_at')
                ->when($filters['site_id'] !== null, fn (Builder $q) => $q->where('site.id', $filters['site_id']))
                ->when($filters['level_id'] !== null, fn (Builder $q) => $q->where('n.id', $filters['level_id']))
                ->selectRaw('alert.nivel_severidad as severity, COUNT(alert.id) as total')->groupBy('alert.nivel_severidad')->get()->keyBy('severity');
        }

        return [
            'occupancy' => $occupancy,
            'agenda_signatures' => [
                'total' => $signatures,
                'signed' => $signed,
                'pending' => max(0, $signatures - $signed),
                'rate' => $signatures > 0 ? round(($signed / $signatures) * 100, 1) : 0.0,
            ],
            'risk' => [
                'available' => $canViewRisk,
                'severities' => collect(['critico', 'alto', 'medio', 'bajo'])->map(static fn (string $severity): array => [
                    'severity' => $severity,
                    'count' => (int) ($riskSeverity->get($severity)->total ?? 0),
                ])->all(),
                'total' => $canViewRisk ? (int) $riskSeverity->sum('total') : null,
            ],
        ];
    }

    private function safeCsvCell(mixed $value): string
    {
        $cell = (string) $value;

        return preg_match('/^[\x00-\x20]*[=+\-@]/u', $cell) === 1 ? "'".$cell : $cell;
    }

    private function formatMoney(mixed $value): string
    {
        return $this->formatCents($this->decimalToCents($value));
    }

    private function decimalToCents(mixed $value): int
    {
        $decimal = trim((string) $value);
        if (! preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $decimal, $matches)) {
            return 0;
        }

        $whole = (int) $matches[2];
        $fraction = str_pad(substr($matches[3] ?? '', 0, 2), 2, '0');
        $cents = ($whole * 100) + (int) $fraction;

        return ($matches[1] ?? '') === '-' ? -$cents : $cents;
    }

    private function formatCents(int $cents): string
    {
        $absolute = abs($cents);
        $formatted = intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);

        return $cents < 0 ? '-'.$formatted : $formatted;
    }
}
