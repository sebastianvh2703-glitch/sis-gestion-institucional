<?php

declare(strict_types=1);

namespace App\Http\Controllers\Enrollment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Enrollment\MoveEnrollmentRequest;
use App\Http\Requests\Enrollment\AvailableStudentsRequest;
use App\Http\Requests\Enrollment\EnrollmentTableRequest;
use App\Http\Requests\Enrollment\SaveEnrollmentRequest;
use App\Http\Resources\Enrollment\MatriculaResource;
use App\Http\Resources\Enrollment\MovimientoMatriculaResource;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use App\Services\Enrollment\EnrollmentService;
use App\Support\JsonApiResponse;
use App\Support\DataTableParameters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function index(Request $request, EnrollmentService $service): View
    {
        return view('administration.enrollments.index', $service->listing(
            $this->institution($request),
            $this->activeSede($request),
            $this->activeSchoolYear($request),
        ) + [
            'resourceBase' => url('/administracion/matriculas'),
            'dataUrl' => route('administration.enrollments.data'),
            'availableStudentsUrl' => route('administration.enrollments.students'),
        ]);
    }

    public function data(EnrollmentTableRequest $request, EnrollmentService $service): JsonResponse
    {
        $columns = [
            0 => 'student_order.apellido_paterno',
            1 => 'level_order.nombre',
            2 => 'section_order.nombre',
            3 => 'matriculas.fecha_matricula',
            4 => 'matriculas.estado',
            5 => 'matriculas.id',
        ];

        return response()->json($service->dataTable(
            $this->institution($request),
            $this->activeSede($request),
            $this->activeSchoolYear($request),
            DataTableParameters::fromRequest($request, $columns, 'student_order.apellido_paterno'),
            $request->validated(),
        ));
    }

    public function availableStudents(AvailableStudentsRequest $request, EnrollmentService $service): JsonResponse
    {
        return JsonApiResponse::success('Estudiantes disponibles', 'Resultados de búsqueda.', [
            'items' => $service->availableStudentOptions(
                $this->institution($request),
                $this->activeSchoolYear($request),
                (string) $request->validated('q', ''),
            ),
        ]);
    }

    public function store(SaveEnrollmentRequest $request, EnrollmentService $service): JsonResponse
    {
        $enrollment = $service->create(
            $this->institution($request),
            $this->activeSede($request),
            $this->activeSchoolYear($request),
            (int) $request->user()->id,
            $request->validated(),
        );

        return JsonApiResponse::success(
            'Matrícula registrada',
            'La vacante quedó reservada en la sección del año escolar activo.',
            MatriculaResource::make($enrollment)->resolve($request),
            201,
        );
    }

    public function show(Request $request, int $matricula, EnrollmentService $service): JsonResponse
    {
        $record = $service->find(
            $this->institution($request),
            $this->activeSede($request),
            $this->activeSchoolYear($request),
            $matricula,
        );

        return JsonApiResponse::success(
            'Matrícula cargada',
            'Datos de matrícula e historial de movimientos disponibles.',
            MatriculaResource::make($record)->resolve($request),
        );
    }

    public function move(MoveEnrollmentRequest $request, int $matricula, EnrollmentService $service): JsonResponse
    {
        $result = $service->move(
            $this->institution($request),
            $this->activeSede($request),
            $this->activeSchoolYear($request),
            $matricula,
            (int) $request->user()->id,
            $request->validated(),
        );

        return JsonApiResponse::success(
            'Movimiento registrado',
            'Se actualizó la matrícula y quedó registrada su trazabilidad.',
            [
                'matricula' => MatriculaResource::make($result['matricula'])->resolve($request),
                'movimiento' => MovimientoMatriculaResource::make($result['movimiento'])->resolve($request),
            ],
        );
    }

    private function institution(Request $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');
        return $institution;
    }

    private function activeSede(Request $request): Sede
    {
        $sede = $request->attributes->get('active_sede');
        abort_unless($sede instanceof Sede, 422, 'Selecciona una sede activa para gestionar matrículas.');
        return $sede;
    }

    private function activeSchoolYear(Request $request): AnioEscolar
    {
        $year = $request->attributes->get('active_school_year');
        abort_unless($year instanceof AnioEscolar, 422, 'Activa un año escolar para gestionar matrículas.');
        return $year;
    }
}
