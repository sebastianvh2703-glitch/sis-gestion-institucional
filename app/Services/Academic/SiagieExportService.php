<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Models\AnioEscolar;
use App\Models\Asistencia;
use App\Models\CalificacionCompetenciaPeriodo;
use App\Models\CalificacionFinalArea;
use App\Models\CriterioEvaluacion;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\MallaCurricular;
use App\Models\PeriodoEvaluacion;
use App\Models\Seccion;
use App\Models\Sede;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\CsvCellSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

final class SiagieExportService
{
    private const ENROLLMENT_STATES = ['matriculado', 'retirado', 'trasladado_salida'];

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /** @return array<string, mixed> */
    public function nomina(
        Institucion $institution,
        Sede $site,
        AnioEscolar $year,
        User $user,
        int $sectionId,
        string $format,
    ): array {
        Gate::authorize('siagie.nomina', $institution);
        $this->assertContext($institution, $site, $year);
        $section = $this->section($institution, $site, $year, $sectionId);
        $enrollments = $this->enrollments($institution, $site, $year, $section, true);
        $issuedAt = now();
        $attendance = $this->attendanceTotals($enrollments, $year);

        $students = $enrollments->map(function (Matricula $enrollment) use ($attendance): array {
            $student = $enrollment->estudiante;
            $guardian = $student?->apoderados->first();

            return $this->studentData($enrollment, $attendance->get($enrollment->id, [])) + [
                'birth_date' => $student?->fecha_nacimiento?->format('d/m/Y'),
                'age' => $student?->fecha_nacimiento?->age,
                'guardian' => $guardian === null ? null : [
                    'name' => $this->personName($guardian),
                    'relationship' => $guardian->pivot?->parentesco,
                    'document' => trim($guardian->tipo_documento.' '.$guardian->numero_documento),
                    'phone' => $guardian->telefono_principal,
                    'email' => $guardian->email,
                ],
                'situation' => $this->enrollmentSituation($enrollment),
            ];
        })->all();

        $report = $this->header($institution, $site, $year, $section, $issuedAt);
        $report['students'] = $students;
        $report['summary'] = $this->rosterSummary($students);

        $this->audit($institution, $user, 'EXPORTACION_NOMINA_SIAGIE', $section, $format, null, 'Nómina de matrícula');

        return $report;
    }

    /** @param array<string, mixed> $report */
    public function nominaCsv(array $report): string
    {
        $rows = [
            ['NÓMINA OFICIAL DE MATRÍCULA SIAGIE'],
            ...$this->headerCsvRows($report),
            [],
            [
                'Apellido paterno', 'Apellido materno', 'Nombres', 'Documento', 'Código SIAGIE',
                'Sexo', 'Fecha de nacimiento', 'Edad a la fecha de emisión', 'Apoderado principal',
                'Vínculo', 'Documento del apoderado', 'Teléfono', 'Correo', 'Estado de matrícula', 'Situación',
            ],
        ];

        foreach ($report['students'] as $student) {
            $guardian = $student['guardian'];
            $rows[] = [
                $student['apellido_paterno'],
                $student['apellido_materno'],
                $student['nombres'],
                $student['document'],
                $student['siagie_code'],
                $student['sex'],
                $student['birth_date'],
                $student['age'],
                $guardian['name'] ?? '',
                $guardian['relationship'] ?? '',
                $guardian['document'] ?? '',
                $guardian['phone'] ?? '',
                $guardian['email'] ?? '',
                $student['enrollment_status'],
                $student['situation'],
            ];
        }

        $rows[] = [];
        $rows[] = ['Resumen', 'Total matriculados', $report['summary']['matriculados']];
        $rows[] = ['Resumen', 'Ingresantes', $report['summary']['ingresantes']];
        $rows[] = ['Resumen', 'Promovidos', $report['summary']['promovidos']];
        $rows[] = ['Resumen', 'Repitentes', $report['summary']['repitentes']];
        $rows[] = ['Resumen', 'Trasladados', $report['summary']['trasladados']];
        $rows[] = ['Resumen', 'Retirados', $report['summary']['retirados']];
        $rows[] = ['Resumen', 'Sexo M', $report['summary']['sexo_m']];
        $rows[] = ['Resumen', 'Sexo F', $report['summary']['sexo_f']];
        $rows[] = [];
        $rows[] = ['Director(a)', '____________________________'];
        $rows[] = ['Secretaría Académica', '____________________________'];

        return $this->writeCsv($rows);
    }

    /** @return array<string, mixed> */
    public function acta(
        Institucion $institution,
        Sede $site,
        AnioEscolar $year,
        User $user,
        int $sectionId,
        ?int $periodId,
        string $format,
    ): array {
        Gate::authorize('siagie.acta', $institution);
        $this->assertContext($institution, $site, $year);
        $section = $this->section($institution, $site, $year, $sectionId);
        $period = $periodId === null
            ? null
            : PeriodoEvaluacion::query()->where('anio_escolar_id', $year->id)->findOrFail($periodId);
        $enrollments = $this->enrollments($institution, $site, $year, $section, false);
        $enrollmentIds = $enrollments->modelKeys();
        $areas = MallaCurricular::query()
            ->forInstitution((int) $institution->id)
            ->forSede((int) $site->id)
            ->forAnioEscolar((int) $year->id)
            ->where('grado_id', $section->grado_id)
            ->with('area')
            ->orderBy('id')
            ->get();
        $attendance = $this->attendanceTotals($enrollments, $year);
        $issuedAt = now();
        $report = $this->header($institution, $site, $year, $section, $issuedAt);
        $report['period'] = [
            'id' => $period?->id,
            'name' => $period?->nombre ?? 'Consolidado anual',
            'type' => $period === null ? 'annual' : 'period',
        ];
        $report['period_options'] = PeriodoEvaluacion::query()
            ->where('anio_escolar_id', $year->id)
            ->orderBy('numero_orden')
            ->get(['id', 'nombre'])
            ->map(fn (PeriodoEvaluacion $option): array => ['id' => $option->id, 'name' => $option->nombre])
            ->all();
        $report['scale'] = match ($section->grado->nivel->tipo_calificacion) {
            'literal' => 'Literal (AD / A / B / C)',
            'vigesimal' => 'Vigesimal (0–20)',
            default => 'Mixta (literal y vigesimal)',
        };

        if ($period === null) {
            [$columns, $students, $summary] = $this->annualActa($enrollments, $areas, $attendance);
        } else {
            [$columns, $students, $summary] = $this->periodActa(
                $institution,
                $site,
                $year,
                $section,
                $period,
                $enrollments,
                $areas,
                $attendance,
            );
        }

        $report['columns'] = $columns;
        $report['students'] = $students;
        $report['summary'] = $summary;

        $this->audit(
            $institution,
            $user,
            'EXPORTACION_ACTA_SIAGIE',
            $section,
            $format,
            $period?->id,
            $period?->nombre ?? 'Consolidado anual',
        );

        return $report;
    }

    /** @param array<string, mixed> $report */
    public function actaCsv(array $report): string
    {
        $rows = [
            ['ACTA CONSOLIDADA DE EVALUACIÓN SIAGIE'],
            ...$this->headerCsvRows($report),
            ['Periodo evaluado', $report['period']['name']],
            ['Escala de calificación', $report['scale']],
            [],
        ];
        $headers = [
            'Apellido paterno', 'Apellido materno', 'Nombres', 'Documento', 'Código SIAGIE',
            'Presentes', 'Tardanzas', 'Faltas',
        ];
        foreach ($report['columns'] as $column) {
            $headers[] = $column['competency'] === null
                ? $column['area']
                : $column['area'].' / '.$column['competency'];
        }
        $headers[] = 'Situación final';
        $rows[] = $headers;

        foreach ($report['students'] as $student) {
            $row = [
                $student['apellido_paterno'],
                $student['apellido_materno'],
                $student['nombres'],
                $student['document'],
                $student['siagie_code'],
                $student['attendance']['presentes'],
                $student['attendance']['tardanzas'],
                $student['attendance']['faltas'],
            ];
            foreach ($report['columns'] as $column) {
                $row[] = $student['grades'][$column['key']] ?? '';
            }
            $row[] = $student['situation'];
            $rows[] = $row;
        }

        $rows[] = [];
        foreach ($report['summary'] as $label => $value) {
            $rows[] = ['Resumen', $label, $value];
        }
        $rows[] = [];
        $rows[] = ['Director(a)', '____________________________'];
        $rows[] = ['Tutor(a) / Docente', $report['header']['tutor'] ?: '____________________________'];

        return $this->writeCsv($rows);
    }

    private function assertContext(Institucion $institution, Sede $site, AnioEscolar $year): void
    {
        abort_unless(
            (int) $site->institucion_id === (int) $institution->id && $site->activo,
            404,
        );
        abort_unless(
            (int) $year->institucion_id === (int) $institution->id && $year->estado === 'activo',
            404,
        );
    }

    private function section(Institucion $institution, Sede $site, AnioEscolar $year, int $sectionId): Seccion
    {
        return Seccion::query()
            ->forInstitution((int) $institution->id)
            ->forSede((int) $site->id)
            ->forAnioEscolar((int) $year->id)
            ->with(['grado.nivel.sede', 'tutor.user'])
            ->findOrFail($sectionId);
    }

    /** @return Collection<int, Matricula> */
    private function enrollments(
        Institucion $institution,
        Sede $site,
        AnioEscolar $year,
        Seccion $section,
        bool $includeGuardians,
    ): Collection {
        $query = Matricula::query()
            ->forInstitution((int) $institution->id)
            ->forSede((int) $site->id)
            ->forAnioEscolar((int) $year->id)
            ->where('matriculas.seccion_id', $section->id)
            ->whereIn('matriculas.estado', self::ENROLLMENT_STATES)
            ->join('estudiantes as siagie_students', 'siagie_students.id', '=', 'matriculas.estudiante_id')
            ->select('matriculas.*')
            ->orderBy('siagie_students.apellido_paterno')
            ->orderBy('siagie_students.apellido_materno')
            ->orderBy('siagie_students.nombres');

        if ($includeGuardians) {
            return $query->with([
                'estudiante.apoderados' => fn ($guardians) => $guardians
                    ->where('apoderados.institucion_id', $institution->id)
                    ->orderByPivot('es_responsable_economico', 'desc')
                    ->orderByPivot('es_contacto_emergencia', 'desc')
                    ->orderBy('apoderados.id'),
            ])->get();
        }

        return $query->with('estudiante')->get();
    }

    /** @return Collection<int, array{presentes:int,tardanzas:int,faltas:int}> */
    private function attendanceTotals(Collection $enrollments, AnioEscolar $year): Collection
    {
        if ($enrollments->isEmpty()) {
            return collect();
        }

        return Asistencia::query()
            ->whereIn('matricula_id', $enrollments->modelKeys())
            ->whereNull('asignacion_docente_id')
            ->when($year->fecha_inicio !== null, fn (Builder $query) => $query->whereDate('fecha', '>=', $year->fecha_inicio))
            ->when($year->fecha_fin !== null, fn (Builder $query) => $query->whereDate('fecha', '<=', $year->fecha_fin))
            ->select('matricula_id')
            ->selectRaw('SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END) AS presentes', ['presente'])
            ->selectRaw('SUM(CASE WHEN estado IN (?, ?) THEN 1 ELSE 0 END) AS tardanzas', [
                'tardanza_injustificada', 'tardanza_justificada',
            ])
            ->selectRaw('SUM(CASE WHEN estado IN (?, ?) THEN 1 ELSE 0 END) AS faltas', [
                'falta_injustificada', 'falta_justificada',
            ])
            ->groupBy('matricula_id')
            ->get()
            ->mapWithKeys(fn ($row): array => [(int) $row->matricula_id => [
                'presentes' => (int) $row->presentes,
                'tardanzas' => (int) $row->tardanzas,
                'faltas' => (int) $row->faltas,
            ]]);
    }

    /** @return array<string, mixed> */
    private function header(
        Institucion $institution,
        Sede $site,
        AnioEscolar $year,
        Seccion $section,
        mixed $issuedAt,
    ): array {
        $level = $section->grado->nivel;

        return [
            'header' => [
                'institution' => $institution->nombre_comercial ?: $institution->razon_social,
                'ruc' => $institution->ruc,
                'modular_code' => $institution->codigo_modular_general ?: $level->codigo_modular,
                'level_modular_code' => $level->codigo_modular,
                'site' => $site->nombre,
                'site_code' => $site->codigo_local,
                'year' => $year->anio,
                'level' => $level->nombre,
                'grade' => $section->grado->nombre,
                'section' => $section->nombre,
                'tutor' => $section->tutor?->user?->name,
                'issued_at' => $issuedAt->format('d/m/Y H:i'),
            ],
        ];
    }

    /** @return list<array{0:string,1:mixed}> */
    private function headerCsvRows(array $report): array
    {
        $header = $report['header'];

        return [
            ['Institución Educativa', $header['institution']],
            ['Código Modular', $header['modular_code'] ?: 'No registrado'],
            ['Código Modular del nivel', $header['level_modular_code'] ?: 'No registrado'],
            ['RUC', $header['ruc']],
            ['Sede', $header['site']],
            ['Código local', $header['site_code']],
            ['Año Escolar', $header['year']],
            ['Nivel', $header['level']],
            ['Grado', $header['grade']],
            ['Sección', $header['section']],
            ['Tutor asignado', $header['tutor'] ?: 'Sin tutor asignado'],
            ['Fecha de emisión', $header['issued_at']],
        ];
    }

    /** @return array<string, mixed> */
    private function studentData(Matricula $enrollment, array $attendance): array
    {
        $student = $enrollment->estudiante;

        return [
            'apellido_paterno' => $student?->apellido_paterno ?? '',
            'apellido_materno' => $student?->apellido_materno ?? '',
            'nombres' => $student?->nombres ?? '',
            'full_name' => $student === null ? '' : $this->personName($student),
            'document' => $student?->numero_documento,
            'document_type' => $student?->tipo_documento,
            'siagie_code' => $student?->codigo_estudiante_siagie,
            'sex' => $student?->sexo,
            'enrollment_code' => $enrollment->codigo_matricula,
            'enrollment_status' => $this->enrollmentStateLabel((string) $enrollment->estado),
            'attendance' => $attendance + ['presentes' => 0, 'tardanzas' => 0, 'faltas' => 0],
        ];
    }

    private function personName(object $person): string
    {
        return trim(implode(' ', array_filter([
            $person->apellido_paterno,
            $person->apellido_materno,
            $person->nombres,
        ], static fn (mixed $part): bool => filled($part))));
    }

    private function enrollmentStateLabel(string $state): string
    {
        return match ($state) {
            'matriculado' => 'Matriculado',
            'retirado' => 'Retirado',
            'trasladado_salida' => 'Trasladado',
            default => 'Sin situación',
        };
    }

    private function enrollmentSituation(Matricula $enrollment): string
    {
        if ($enrollment->estado === 'retirado') {
            return 'Retirado';
        }
        if ($enrollment->estado === 'trasladado_salida') {
            return 'Trasladado';
        }
        if ($enrollment->tipo_matricula === 'traslado_ingreso' || $enrollment->condicion === 'ingreso_nuevo') {
            return 'Ingresante';
        }

        return match ($enrollment->condicion) {
            'promovido' => 'Promovido',
            'repitente' => 'Repitente',
            default => 'Matriculado regular',
        };
    }

    /** @param list<array<string, mixed>> $students
     * @return array<string, int>
     */
    private function rosterSummary(array $students): array
    {
        return [
            'registros' => count($students),
            'matriculados' => count(array_filter($students, static fn (array $student): bool => $student['enrollment_status'] === 'Matriculado')),
            'ingresantes' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Ingresante')),
            'promovidos' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Promovido')),
            'repitentes' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Repitente')),
            'trasladados' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Trasladado')),
            'retirados' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Retirado')),
            'sexo_m' => count(array_filter($students, static fn (array $student): bool => $student['sex'] === 'M')),
            'sexo_f' => count(array_filter($students, static fn (array $student): bool => $student['sex'] === 'F')),
        ];
    }

    /** @return array{0:list<array<string,mixed>>,1:list<array<string,mixed>>,2:array<string,int>} */
    private function annualActa(
        Collection $enrollments,
        Collection $areas,
        Collection $attendance,
    ): array {
        $areaIds = $areas->modelKeys();
        $finals = $enrollments->isEmpty() || $areas->isEmpty()
            ? collect()
            : CalificacionFinalArea::query()
                ->whereIn('matricula_id', $enrollments->modelKeys())
                ->whereIn('malla_curricular_id', $areaIds)
                ->get()
                ->groupBy('matricula_id')
                ->map(fn (Collection $items): Collection => $items->keyBy('malla_curricular_id'));
        $columns = $areas->map(fn (MallaCurricular $mesh): array => [
            'key' => (string) $mesh->id,
            'area' => $mesh->area?->nombre ?? 'Área curricular',
            'competency' => null,
        ])->all();
        $students = [];

        foreach ($enrollments as $enrollment) {
            $records = $finals->get($enrollment->id, collect());
            $grades = [];
            foreach ($areas as $mesh) {
                $record = $records->get($mesh->id);
                $grades[(string) $mesh->id] = $record?->calificacion_final_acta;
            }
            $situation = $this->annualSituation($enrollment, $records, $areas);
            $students[] = $this->studentData($enrollment, $attendance->get($enrollment->id, [])) + [
                'grades' => $grades,
                'situation' => $situation,
            ];
        }

        return [$columns, $students, $this->annualSummary($students)];
    }

    private function annualSituation(Matricula $enrollment, Collection $records, Collection $areas): string
    {
        if ($enrollment->estado === 'retirado') {
            return 'Retirado';
        }
        if ($enrollment->estado === 'trasladado_salida') {
            return 'Trasladado';
        }
        if ($areas->isEmpty() || $records->count() < $areas->count()) {
            return 'Pendiente';
        }
        if ($records->contains(fn (CalificacionFinalArea $record): bool => $record->requiere_recuperacion)) {
            return 'Requiere recuperación';
        }
        if ($records->contains(fn (CalificacionFinalArea $record): bool => $record->estado_final === 'desaprobado')) {
            return 'Desaprobado';
        }
        if ($records->contains(fn (CalificacionFinalArea $record): bool => $record->estado_final === 'postergado')) {
            return 'Pendiente';
        }

        return $records->every(fn (CalificacionFinalArea $record): bool => $record->estado_final === 'aprobado')
            ? 'Aprobado'
            : 'Pendiente';
    }

    /** @param list<array<string, mixed>> $students
     * @return array<string, int>
     */
    private function annualSummary(array $students): array
    {
        return [
            'Aprobados' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Aprobado')),
            'Desaprobados' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Desaprobado')),
            'Requieren recuperación' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Requiere recuperación')),
            'Pendientes' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Pendiente')),
            'Retirados' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Retirado')),
            'Trasladados' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Trasladado')),
        ];
    }

    /** @return array{0:list<array<string,mixed>>,1:list<array<string,mixed>>,2:array<string,int>} */
    private function periodActa(
        Institucion $institution,
        Sede $site,
        AnioEscolar $year,
        Seccion $section,
        PeriodoEvaluacion $period,
        Collection $enrollments,
        Collection $areas,
        Collection $attendance,
    ): array {
        $areaIds = $areas->modelKeys();
        $levelId = (int) $section->grado->nivel_id;
        $criteria = $areaIds === []
            ? collect()
            : CriterioEvaluacion::query()
                ->forInstitution((int) $institution->id)
                ->forSede((int) $site->id)
                ->forAnioEscolar((int) $year->id)
                ->whereIn('malla_curricular_id', $areaIds)
                ->where('periodo_id', $period->id)
                ->where('tipo_matriz', 'academico')
                ->whereHas('competencia.area', fn (Builder $area) => $area->where('nivel_id', $levelId))
                ->with('competencia.area')
                ->orderBy('malla_curricular_id')
                ->orderBy('competencia_id')
                ->orderBy('orden')
                ->get();
        $competencies = $criteria->pluck('competencia')->filter()->unique('id')->values();
        $competencyIds = $competencies->pluck('id')->all();
        $summaries = $enrollments->isEmpty() || $competencyIds === []
            ? collect()
            : CalificacionCompetenciaPeriodo::query()
                ->whereIn('matricula_id', $enrollments->modelKeys())
                ->where('periodo_id', $period->id)
                ->whereIn('competencia_id', $competencyIds)
                ->whereHas('competencia.area', fn (Builder $area) => $area->where('nivel_id', $levelId))
                ->get()
                ->groupBy('matricula_id')
                ->map(fn (Collection $items): Collection => $items->keyBy('competencia_id'));
        $columns = $competencies->map(fn ($competency): array => [
            'key' => (string) $competency->id,
            'area' => $competency->area?->nombre ?? 'Área curricular',
            'competency' => $competency->nombre,
        ])->all();
        $students = [];
        $scaleType = (string) $section->grado->nivel->tipo_calificacion;

        foreach ($enrollments as $enrollment) {
            $records = $summaries->get($enrollment->id, collect());
            $grades = [];
            foreach ($competencies as $competency) {
                $grades[(string) $competency->id] = $this->periodGrade($records->get($competency->id), $scaleType);
            }
            $hasGrade = collect($grades)->contains(static fn (?string $grade): bool => $grade !== null && $grade !== '');
            $situation = match ($enrollment->estado) {
                'retirado' => 'Retirado',
                'trasladado_salida' => 'Trasladado',
                default => $hasGrade ? 'Evaluado' : 'Pendiente',
            };
            $students[] = $this->studentData($enrollment, $attendance->get($enrollment->id, [])) + [
                'grades' => $grades,
                'situation' => $situation,
            ];
        }

        return [$columns, $students, [
            'Evaluados' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Evaluado')),
            'Pendientes' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Pendiente')),
            'Retirados' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Retirado')),
            'Trasladados' => count(array_filter($students, static fn (array $student): bool => $student['situation'] === 'Trasladado')),
        ]];
    }

    private function periodGrade(?CalificacionCompetenciaPeriodo $summary, string $scaleType): ?string
    {
        if ($summary === null) {
            return null;
        }
        $literal = filled($summary->nivel_logro_literal) ? (string) $summary->nivel_logro_literal : null;
        $numeric = $summary->promedio_numerico === null ? null : (string) $summary->promedio_numerico;

        return match ($scaleType) {
            'literal' => $literal ?? $numeric,
            'vigesimal' => $numeric ?? $literal,
            default => implode(' / ', array_filter([$literal, $numeric], static fn (?string $value): bool => $value !== null)),
        };
    }

    private function audit(
        Institucion $institution,
        User $user,
        string $action,
        Seccion $section,
        string $format,
        ?int $periodId,
        string $periodName,
    ): void {
        $this->auditLogger->log(
            (int) $institution->id,
            (int) $user->id,
            $action,
            'secciones',
            (int) $section->id,
            null,
            [
                'seccion_id' => (int) $section->id,
                'formato' => $format,
                'periodo_id' => $periodId,
                'periodo' => $periodName,
            ],
        );
    }

    /** @param list<array<int, mixed>> $rows */
    private function writeCsv(array $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('No fue posible preparar la exportación SIAGIE.');
        }

        fwrite($stream, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            $safeRow = array_map(CsvCellSanitizer::sanitize(...), $row);
            if (fputcsv($stream, $safeRow, ',', '"', '\\') === false) {
                fclose($stream);
                throw new RuntimeException('No fue posible escribir el archivo CSV SIAGIE.');
            }
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        if ($csv === false) {
            throw new RuntimeException('No fue posible leer la exportación SIAGIE.');
        }

        return $csv;
    }
}
