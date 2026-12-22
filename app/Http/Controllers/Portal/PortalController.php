<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\PortalFamilyRequest;
use App\Http\Requests\Portal\PortalRequest;
use App\Http\Resources\Portal\PortalAttendanceResource;
use App\Http\Resources\Portal\PortalChargeResource;
use App\Http\Resources\Portal\PortalGradeResource;
use App\Http\Resources\Portal\PortalReceiptResource;
use App\Http\Resources\Portal\PortalStudentResource;
use App\Models\AnioEscolar;
use App\Models\Estudiante;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Services\Portal\PortalService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class PortalController extends Controller
{
    public function grades(PortalRequest $request, PortalService $service): View
    {
        $institution = $this->institution($request);
        $year = $this->year($request);
        $context = $service->studentContext(
            $request->user(), $institution, $year, $this->studentId($request),
        );
        $student = $context['student'];
        $enrollment = $context['enrollment'];

        $gradeRows = $student && $enrollment && $year
            ? $service->grades($institution, $year, $enrollment)
            : collect();
        $annualGrades = $student && $enrollment && $year
            ? $service->annualGrades($institution, $year, $enrollment)
            : collect();

        if ($student) {
            Gate::authorize('portal.viewAttendance', [$student, $institution]);
        }

        return view('portal.grades.index', [
            'students' => PortalStudentResource::collection($context['students'])->resolve($request),
            'student' => $student ? PortalStudentResource::make($student)->resolve($request) : null,
            'enrollment' => $enrollment,
            'schoolYear' => $year,
            'grades' => PortalGradeResource::collection($gradeRows)->resolve($request),
            'annualGrades' => $annualGrades->map(fn ($grade): array => [
                'area' => $grade->malla?->area?->nombre ?? 'Área curricular',
                'literal' => $grade->calificacion_anual_literal,
                'numeric' => $grade->calificacion_anual_numerica,
                'final' => $grade->calificacion_final_acta,
                'status' => $grade->estado_final,
            ])->all(),
            'reportUrl' => $enrollment ? route('portal.grades.report', $enrollment->id) : null,
        ]);
    }

    public function report(PortalRequest $request, int $matricula, PortalService $service): View
    {
        $institution = $this->institution($request);
        $year = $this->year($request);
        $enrollment = Matricula::query()
            ->with(['estudiante.apoderados', 'seccion.grado.nivel', 'anioEscolar'])
            ->find($matricula);

        abort_unless($enrollment instanceof Matricula, 403, 'No tienes acceso a esta libreta.');
        $student = $enrollment->estudiante;
        abort_unless($student instanceof Estudiante, 403, 'No tienes acceso a esta libreta.');
        Gate::authorize('portal.viewAcademicRecord', [$student, $institution]);
        abort_unless($year instanceof AnioEscolar
            && (int) $enrollment->anio_escolar_id === (int) $year->id
            && in_array($enrollment->estado, ['pre_matriculado', 'matriculado', 'retirado', 'trasladado_salida'], true), 403,
        'La libreta solicitada no pertenece al año escolar activo.');

        $students = $service->students($request->user(), $institution, $year);
        $gradeRows = $service->grades($institution, $year, $enrollment);
        $annualGrades = $service->annualGrades($institution, $year, $enrollment);
        $subscription = $request->attributes->get('active_subscription');

        return view('portal.grades.report', [
            'institution' => $institution,
            'student' => $student,
            'enrollment' => $enrollment,
            'schoolYear' => $year,
            'grades' => PortalGradeResource::collection($gradeRows)->resolve($request),
            'annualGrades' => $annualGrades,
            'showInstitutionLogo' => (bool) $subscription?->plan?->marca_blanca,
            'students' => PortalStudentResource::collection($students)->resolve($request),
        ]);
    }

    public function attendance(PortalRequest $request, PortalService $service): View
    {
        $institution = $this->institution($request);
        $year = $this->year($request);
        $context = $service->studentContext(
            $request->user(), $institution, $year, $this->studentId($request),
        );
        $student = $context['student'];
        $enrollment = $context['enrollment'];

        if ($student) {
            Gate::authorize('portal.viewAcademicRecord', [$student, $institution]);
        }

        $attendance = $year && $student && $enrollment
            ? $service->attendance($institution, $year, $enrollment, $this->month($request))
            : ['records' => collect(), 'totals' => ['presentes' => 0, 'tardanzas' => 0, 'faltas' => 0, 'justificadas' => 0], 'month' => $this->month($request) ?? (int) now()->month];

        return view('portal.attendance.index', [
            'students' => PortalStudentResource::collection($context['students'])->resolve($request),
            'student' => $student ? PortalStudentResource::make($student)->resolve($request) : null,
            'enrollment' => $enrollment,
            'schoolYear' => $year,
            'attendance' => PortalAttendanceResource::collection($attendance['records'])->resolve($request),
            'totals' => $attendance['totals'],
            'month' => $attendance['month'],
        ]);
    }

    public function account(PortalFamilyRequest $request, PortalService $service): View
    {
        $institution = $this->institution($request);
        $year = $this->year($request);
        $context = $service->studentContext(
            $request->user(), $institution, $year, $this->studentId($request), financial: true,
        );
        $student = $context['student'];
        $enrollment = $context['enrollment'];

        if ($student) {
            Gate::authorize('portal.viewFamilyAccount', [$student, $institution]);
        }

        $account = $year && $student && $enrollment
            ? $service->account($request->user(), $institution, $year, $student, $enrollment)
            : ['charges' => collect(), 'receipts' => collect()];

        return view('portal.account.index', [
            'students' => PortalStudentResource::collection($context['students'])->resolve($request),
            'student' => $student ? PortalStudentResource::make($student)->resolve($request) : null,
            'enrollment' => $enrollment,
            'schoolYear' => $year,
            'charges' => PortalChargeResource::collection($account['charges'])->resolve($request),
            'receipts' => PortalReceiptResource::collection($account['receipts'])->resolve($request),
        ]);
    }

    public function ticket(PortalFamilyRequest $request, int $comprobante, PortalService $service): View
    {
        $institution = $this->institution($request);
        $receipt = $service->receipt($request->user(), $institution, $comprobante);

        return view('portal.account.ticket', [
            'receipt' => $receipt,
            'payment' => $receipt->pago,
            'institution' => $institution,
        ]);
    }

    private function institution(PortalRequest $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');

        return $institution;
    }

    private function year(PortalRequest $request): ?AnioEscolar
    {
        $year = $request->attributes->get('active_school_year');

        return $year instanceof AnioEscolar ? $year : null;
    }

    private function studentId(PortalRequest $request): ?int
    {
        $value = $request->validated('estudiante_id');

        return is_numeric($value) ? (int) $value : null;
    }

    private function month(PortalRequest $request): ?int
    {
        $value = $request->validated('mes');

        return is_numeric($value) ? (int) $value : null;
    }
}
