<?php

declare(strict_types=1);

namespace App\Http\Requests\Enrollment;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SaveEnrollmentRequest extends EnrollmentRequest
{
    public function rules(): array
    {
        $institutionId = $this->institutionalId();
        $sedeId = $this->activeSedeId();
        $yearId = $this->activeYearId();

        return [
            'estudiante_id' => [
                'required',
                'integer',
                Rule::exists('estudiantes', 'id')->where('institucion_id', $institutionId)
                    ->where('estado_general', 'activo')->whereNull('deleted_at'),
            ],
            'seccion_id' => [
                'required',
                'integer',
                Rule::exists('secciones', 'id')->where(fn ($query) => $query
                    ->where('anio_escolar_id', $yearId)
                    ->where('activo', true)
                    ->whereIn('grado_id', DB::table('grados')->select('id')->whereIn(
                        'nivel_id',
                        DB::table('niveles_educativos')->select('id')->where('sede_id', $sedeId),
                    ))),
            ],
            'fecha_matricula' => ['required', 'date'],
            'tipo_matricula' => ['required', Rule::in(['regular', 'traslado_ingreso', 'reincorporacion'])],
            'condicion' => ['required', Rule::in(['promovido', 'repitente', 'ingreso_nuevo'])],
            'estado' => ['required', Rule::in(['pre_matriculado', 'matriculado'])],
            'observaciones' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
