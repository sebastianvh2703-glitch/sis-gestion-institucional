<?php

declare(strict_types=1);

namespace App\Http\Controllers\Enrollment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Enrollment\SaveStudentRequest;
use App\Http\Requests\Enrollment\StudentActionRequest;
use App\Http\Requests\Enrollment\StudentTableRequest;
use App\Http\Requests\Enrollment\GuardianOptionsRequest;
use App\Http\Resources\Enrollment\EstudianteResource;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use App\Services\Enrollment\StudentService;
use App\Support\JsonApiResponse;
use App\Support\DataTableParameters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request, StudentService $service): View
    {
        return view('administration.students.index', $service->listing(
            $this->institution($request),
            $this->activeSchoolYearOrNull($request),
        ) + [
            'resourceBase' => url('/administracion/estudiantes'),
            'dataUrl' => route('administration.students.data'),
            'guardianOptionsUrl' => route('administration.students.guardians'),
        ]);
    }

    public function data(StudentTableRequest $request, StudentService $service): JsonResponse
    {
        $year = $this->activeSchoolYearOrNull($request);
        $columns = [
            0 => 'apellido_paterno',
            1 => 'id',
            2 => 'id',
            3 => 'estado_general',
        ];

        return response()->json($service->dataTable(
            $this->institution($request),
            $year,
            DataTableParameters::fromRequest($request, $columns, 'apellido_paterno'),
            $request->validated(),
        ));
    }

    public function guardianOptions(GuardianOptionsRequest $request, StudentService $service): JsonResponse
    {
        return JsonApiResponse::success('Apoderados disponibles', 'Resultados de búsqueda.', [
            'items' => $service->guardianOptions($this->institution($request), (string) $request->validated('q', '')),
        ]);
    }

    public function store(SaveStudentRequest $request, StudentService $service): JsonResponse
    {
        $student = $service->create(
            $this->institution($request),
            $this->activeSede($request),
            $this->activeSchoolYearOrNull($request),
            $request->validated(),
        );

        return JsonApiResponse::success(
            'Estudiante registrado',
            'La ficha personal y los vínculos familiares se guardaron correctamente.',
            EstudianteResource::make($student)->resolve($request),
            201,
        );
    }

    public function show(Request $request, int $estudiante, StudentService $service): JsonResponse
    {
        $student = $service->find($this->institution($request), $estudiante, $this->activeSchoolYearOrNull($request));
        return JsonApiResponse::success('Estudiante cargado', 'Datos personales, médicos y familiares disponibles.', EstudianteResource::make($student)->resolve($request));
    }

    public function update(SaveStudentRequest $request, int $estudiante, StudentService $service): JsonResponse
    {
        $student = $service->update(
            $this->institution($request),
            $this->activeSede($request),
            $this->activeSchoolYearOrNull($request),
            $estudiante,
            $request->validated(),
        );

        return JsonApiResponse::success(
            'Ficha actualizada',
            'Los datos del estudiante y sus vínculos familiares se actualizaron.',
            EstudianteResource::make($student)->resolve($request),
        );
    }

    public function destroy(StudentActionRequest $request, int $estudiante, StudentService $service): JsonResponse
    {
        $service->delete($this->institution($request), $estudiante);
        return JsonApiResponse::success('Ficha archivada', 'La ficha se archivó sin borrar la trazabilidad histórica.');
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
        abort_unless($sede instanceof Sede, 422, 'Selecciona una sede activa para crear cuentas familiares.');
        return $sede;
    }

    private function activeSchoolYearOrNull(Request $request): ?AnioEscolar
    {
        $year = $request->attributes->get('active_school_year');
        return $year instanceof AnioEscolar ? $year : null;
    }
}
