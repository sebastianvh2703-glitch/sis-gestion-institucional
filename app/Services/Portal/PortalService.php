<?php

declare(strict_types=1);

namespace App\Services\Portal;

use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\Asistencia;
use App\Models\CalificacionCompetenciaPeriodo;
use App\Models\CalificacionFinalArea;
use App\Models\ComprobanteElectronico;
use App\Models\CuentaPorCobrar;
use App\Models\Estudiante;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\MallaCurricular;
use App\Models\PagoRecibo;
use App\Models\User;
use App\Policies\PortalPolicy;
use App\Services\Institutional\PlanFeatureAccess;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

final class PortalService
{
    public function __construct(
        private readonly PortalPolicy $policy,
        private readonly PlanFeatureAccess $planFeatures,
    ) {}

    /** @return EloquentCollection<int, Estudiante> */
    public function students(User $user, Institucion $institution, ?AnioEscolar $year): EloquentCollection
    {
        if ($year === null || (int) $year->institucion_id !== (int) $institution->id) {
            return new EloquentCollection();
        }

        $role = $this->policy->roleFor($user, $institution);
        if ($role === null) {
            return new EloquentCollection();
        }

        $query = Estudiante::query()
            ->forInstitution((int) $institution->id)
            ->whereHas('matriculas', fn ($matriculas) => $matriculas
                ->where('anio_escolar_id', $year->id)
                ->whereIn('estado', ['pre_matriculado', 'matriculado', 'retirado', 'trasladado_salida']))
            ->with(['matriculas' => fn ($matriculas) => $matriculas
                ->where('anio_escolar_id', $year->id)
                ->whereIn('estado', ['pre_matriculado', 'matriculado', 'retirado', 'trasladado_salida'])
                ->with(['seccion.grado.nivel'])]);

        if ($role === 'padre_apoderado') {
            $query->with('apoderados');
            $query->whereHas('apoderados', fn ($guardians) => $guardians
                ->where('apoderados.institucion_id', $institution->id)
                ->where('apoderados.user_id', $user->id));
        } else {
            $query->where('user_id', $user->id);
        }

        return $query->orderBy('apellido_paterno')->orderBy('apellido_materno')->orderBy('nombres')->get();
    }

    /** @return array{students: EloquentCollection<int, Estudiante>, student: ?Estudiante, enrollment: ?Matricula} */
    public function studentContext(
        User $user,
        Institucion $institution,
        ?AnioEscolar $year,
        ?int $studentId = null,
        bool $financial = false,
    ): array {
        $students = $this->students($user, $institution, $year);
        if ($studentId === null) {
            $student = $students->first();
            $enrollment = $student?->matriculas->first();
            if ($student !== null) {
                Gate::authorize($financial ? 'portal.viewFamilyAccount' : 'portal.viewAcademicRecord', [$student, $institution]);
            }

            return ['students' => $students, 'student' => $student, 'enrollment' => $enrollment];
        }

        $student = Estudiante::query()
            ->with('apoderados')
            ->forInstitution((int) $institution->id)
            ->find($studentId);

        abort_unless($student instanceof Estudiante, 403, 'No tienes acceso a este estudiante.');
        Gate::authorize($financial ? 'portal.viewFamilyAccount' : 'portal.viewAcademicRecord', [$student, $institution]);

        abort_unless($year instanceof AnioEscolar, 403, 'El estudiante no pertenece al año escolar activo.');
        $enrollment = $this->activeEnrollment($student, $institution, $year);
        abort_unless($enrollment instanceof Matricula, 403, 'No tienes acceso a esta matrícula en el año activo.');
        $student->setRelation('matriculas', new EloquentCollection([$enrollment]));

        return ['students' => $students, 'student' => $student, 'enrollment' => $enrollment];
    }

    public function activeEnrollment(Estudiante $student, Institucion $institution, AnioEscolar $year): ?Matricula
    {
        if ((int) $year->institucion_id !== (int) $institution->id
            || (int) $student->institucion_id !== (int) $institution->id) {
            return null;
        }

        return Matricula::query()
            ->forInstitution((int) $institution->id)
            ->where('estudiante_id', $student->id)
            ->where('anio_escolar_id', $year->id)
            ->whereIn('estado', ['pre_matriculado', 'matriculado', 'retirado', 'trasladado_salida'])
            ->with(['seccion.grado.nivel', 'anioEscolar'])
            ->first();
    }

    /** @return EloquentCollection<int, CalificacionCompetenciaPeriodo> */
    public function grades(Institucion $institution, AnioEscolar $year, Matricula $enrollment): EloquentCollection
    {
        $gradeId = (int) $enrollment->seccion?->grado_id;
        $competencyIds = MallaCurricular::query()
            ->forInstitution((int) $institution->id)
            ->forAnioEscolar((int) $year->id)
            ->where('grado_id', $gradeId)
            ->with('area.competencias:id,area_id,nombre,orden')
            ->get()
            ->flatMap(fn (MallaCurricular $mesh) => $mesh->area?->competencias->pluck('id') ?? collect())
            ->unique()->values();

        if ($competencyIds->isEmpty()) {
            return new EloquentCollection();
        }

        return CalificacionCompetenciaPeriodo::query()
            ->where('matricula_id', $enrollment->id)
            ->whereIn('competencia_id', $competencyIds)
            ->whereHas('periodo', fn ($periods) => $periods->where('anio_escolar_id', $year->id))
            ->with(['competencia.area', 'periodo'])
            ->get()
            ->sortBy(fn (CalificacionCompetenciaPeriodo $grade) => [
                $grade->competencia?->area?->orden_libreta ?? 0,
                $grade->competencia?->orden ?? 0,
                $grade->periodo?->numero_orden ?? 0,
            ])->values();
    }

    /** @return EloquentCollection<int, CalificacionFinalArea> */
    public function annualGrades(Institucion $institution, AnioEscolar $year, Matricula $enrollment): EloquentCollection
    {
        $gradeId = (int) $enrollment->seccion?->grado_id;

        return CalificacionFinalArea::query()
            ->where('matricula_id', $enrollment->id)
            ->whereHas('malla', fn ($mesh) => $mesh
                ->where('anio_escolar_id', $year->id)
                ->where('grado_id', $gradeId)
                ->whereHas('anioEscolar', fn ($schoolYear) => $schoolYear->where('institucion_id', $institution->id)))
            ->with('malla.area')
            ->get()
            ->sortBy(fn (CalificacionFinalArea $grade) => $grade->malla?->area?->orden_libreta ?? 0)
            ->values();
    }

    /** @return array{records: EloquentCollection<int, Asistencia>, totals: array<string, int>, month: int} */
    public function attendance(
        Institucion $institution,
        AnioEscolar $year,
        Matricula $enrollment,
        ?int $month = null,
    ): array {
        $month = $month !== null && $month >= 1 && $month <= 12 ? $month : now()->month;
        $firstDay = CarbonImmutable::create((int) $year->anio, $month, 1)->startOfMonth();
        $lastDay = $firstDay->endOfMonth();
        $records = Asistencia::query()
            ->forInstitution((int) $institution->id)
            ->forAnioEscolar((int) $year->id)
            ->where('matricula_id', $enrollment->id)
            ->whereBetween('fecha', [$firstDay->toDateString(), $lastDay->toDateString()])
            ->with('asignacion.malla.area')
            ->orderBy('fecha')->orderBy('id')->get();

        return [
            'records' => $records,
            'month' => $month,
            'totals' => [
                'presentes' => $records->where('estado', 'presente')->count(),
                'tardanzas' => $records->whereIn('estado', ['tardanza_injustificada', 'tardanza_justificada'])->count(),
                'faltas' => $records->whereIn('estado', ['falta_injustificada', 'falta_justificada'])->count(),
                'justificadas' => $records->whereIn('estado', ['tardanza_justificada', 'falta_justificada'])->count(),
            ],
        ];
    }

    /** @return array{charges: EloquentCollection<int, CuentaPorCobrar>, receipts: Collection<int, PagoRecibo>} */
    public function account( User $user, Institucion $institution, AnioEscolar $year, Estudiante $student, Matricula $enrollment): array
    {
        abort_unless($this->policy->viewFamilyAccount($user, $student, $institution), 403);

        $charges = CuentaPorCobrar::query()
            ->forInstitution((int) $institution->id)
            ->forAnioEscolar((int) $year->id)
            ->where('matricula_id', $enrollment->id)
            ->with('concepto')
            ->orderByDesc('fecha_vencimiento')->orderByDesc('id')->get();

        $guardian = Apoderado::query()->where('institucion_id', $institution->id)->where('user_id', $user->id)->first();
        if ($guardian === null) {
            return ['charges' => $charges, 'receipts' => collect()];
        }

        $payments = PagoRecibo::query()
            ->forInstitution((int) $institution->id)
            ->where('estado', 'procesado')
            ->whereHas('detalles.cuenta', fn ($accounts) => $accounts->where('matricula_id', $enrollment->id))
            ->whereHas('detalles.cuenta.matricula.estudiante.apoderados', fn ($guardians) => $guardians
                ->where('apoderados.institucion_id', $institution->id)->where('apoderados.user_id', $user->id))
            ->with([
                'comprobante',
                'apoderadoPagador',
                'detalles.cuenta.matricula.estudiante.apoderados',
                'sede',
            ])
            ->orderByDesc('fecha_pago')->get();

        $payments = $payments->filter(fn (PagoRecibo $payment): bool => $payment->comprobante === null
            || $this->policy->viewReceipt($user, $payment->comprobante, $institution))->values();

        foreach ($payments as $payment) {
            $payment->setAttribute('portal_monto_aplicado', $payment->detalles
                ->filter(fn ($detail) => (int) $detail->cuenta?->matricula_id === (int) $enrollment->id)
                ->sum(fn ($detail) => (float) $detail->monto_aplicado));
            $ticket = $payment->comprobante;
            if ($ticket !== null) {
                $ticket->setRelation('pago', $payment);
            }
            $payment->setAttribute('portal_ticket_url', $ticket !== null
                && $this->policy->viewReceipt($user, $ticket, $institution)
                ? route('portal.account.ticket', $ticket->id)
                : null);
        }

        return ['charges' => $charges, 'receipts' => $payments];
    }

    public function receipt(User $user, Institucion $institution, int $receiptId): ComprobanteElectronico
    {
        $receipt = ComprobanteElectronico::query()
            ->with([
                'pago.sede.institucion',
                'pago.apoderadoPagador',
                'pago.detalles.cuenta.matricula.estudiante.apoderados',
            ])
            ->find($receiptId);

        abort_unless($receipt instanceof ComprobanteElectronico, 403, 'No tienes acceso a este comprobante.');
        abort_unless($this->policy->viewReceipt($user, $receipt, $institution), 403, 'No tienes acceso a este comprobante.');

        return $receipt;
    }

    /** @return array<string, mixed>|null */
    public function dashboard(User $user, Institucion $institution, ?AnioEscolar $year): ?array
    {
        $role = $this->policy->roleFor($user, $institution);
        if ($role === null) {
            return null;
        }

        $students = $this->students($user, $institution, $year);
        $enrollmentIds = $students->flatMap(fn (Estudiante $student) => $student->matriculas->pluck('id'))->values();
        $since = now()->subDays(29)->toDateString();
        $until = today()->toDateString();
        $attendanceTotal = $enrollmentIds->isEmpty() ? 0 : Asistencia::query()
            ->whereIn('matricula_id', $enrollmentIds)
            ->whereBetween('fecha', [$since, $until])->count();
        $attendancePresent = $enrollmentIds->isEmpty() ? 0 : Asistencia::query()
            ->whereIn('matricula_id', $enrollmentIds)
            ->whereBetween('fecha', [$since, $until])
            ->whereIn('estado', ['presente', 'tardanza_injustificada', 'tardanza_justificada'])->count();
        $pendingAgenda = $enrollmentIds->isEmpty() ? 0 : \App\Models\AgendaEventoIncidencia::query()
            ->whereIn('matricula_id', $enrollmentIds)
            ->where('requiere_firma_padre', true)->whereNull('firmado_por_apoderado_id')->count();

        $showFinancialSummary = $role === 'padre_apoderado' && $this->planFeatures->allows($institution, 'tesoreria');
        $financial = ['vencidas' => 0, 'proximas' => 0];
        if ($showFinancialSummary && $enrollmentIds->isNotEmpty()) {
            $financial['vencidas'] = CuentaPorCobrar::query()->forInstitution((int) $institution->id)
                ->whereIn('matricula_id', $enrollmentIds)->where('saldo_pendiente', '>', 0)
                ->whereIn('estado', ['pendiente', 'pagado_parcial', 'vencido'])
                ->where('fecha_vencimiento', '<', today()->toDateString())->count();
            $financial['proximas'] = CuentaPorCobrar::query()->forInstitution((int) $institution->id)
                ->whereIn('matricula_id', $enrollmentIds)->where('saldo_pendiente', '>', 0)
                ->whereIn('estado', ['pendiente', 'pagado_parcial', 'vencido'])
                ->whereBetween('fecha_vencimiento', [today()->toDateString(), today()->addDays(15)->toDateString()])->count();
        }

        return [
            'role' => $role,
            'students' => $students,
            'attendance_percent' => $attendanceTotal > 0 ? (int) round($attendancePresent / $attendanceTotal * 100) : null,
            'pending_agenda' => $pendingAgenda,
            'show_financial_summary' => $showFinancialSummary,
            'financial' => $financial,
        ];
    }
}
