<?php

declare(strict_types=1);

namespace App\Http\Requests\Academic;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SaveAsignacionRequest extends AcademicRequest
{
    public function rules(): array
    {
        $institutionId = $this->institutionalId();
        $sedeId = $this->activeSedeId();
        $yearId = $this->activeYearId();
        $assignmentId = $this->route('asignacion');

        return [
            'seccion_id' => ['required', 'integer', Rule::exists('secciones', 'id')->where(fn ($query) => $query->where('anio_escolar_id', $yearId)->whereIn('grado_id', DB::table('grados')->select('id')->whereIn('nivel_id', DB::table('niveles_educativos')->select('id')->where('sede_id', $sedeId))))],
            'malla_curricular_id' => ['required', 'integer', Rule::exists('malla_curricular', 'id')->where(fn ($query) => $query->where('anio_escolar_id', $yearId)->whereIn('grado_id', DB::table('grados')->select('id')->whereIn('nivel_id', DB::table('niveles_educativos')->select('id')->where('sede_id', $sedeId))))],
            'docente_id' => [
                'required', 'integer',
                Rule::exists('personal_institucional', 'id')->where(fn ($query) => $query->whereIn('sede_id', DB::table('sedes')->select('id')->where('institucion_id', $institutionId)))->where('estado_laboral', 'activo')->whereNull('deleted_at'),
                Rule::unique('asignaciones_docentes', 'docente_id')->where('seccion_id', $this->input('seccion_id'))
                    ->where('malla_curricular_id', $this->input('malla_curricular_id'))->ignore($assignmentId),
            ],
            'es_titular' => ['required', 'boolean'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
        ];
    }
}
