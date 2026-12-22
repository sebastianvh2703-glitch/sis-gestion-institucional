<?php

declare(strict_types=1);

namespace App\Http\Requests\Enrollment;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MoveEnrollmentRequest extends EnrollmentRequest
{
    public function rules(): array
    {
        $sedeId = $this->activeSedeId();
        $yearId = $this->activeYearId();

        return [
            'tipo_movimiento' => ['required', Rule::in(['cambio_seccion', 'retiro', 'traslado_externo'])],
            'seccion_destino_id' => [
                'nullable',
                'required_if:tipo_movimiento,cambio_seccion',
                'integer',
                Rule::exists('secciones', 'id')->where(fn ($query) => $query
                    ->where('anio_escolar_id', $yearId)
                    ->where('activo', true)
                    ->whereIn('grado_id', DB::table('grados')->select('id')->whereIn(
                        'nivel_id',
                        DB::table('niveles_educativos')->select('id')->where('sede_id', $sedeId),
                    ))),
            ],
            'motivo' => ['required', 'string', 'max:10000'],
            'fecha_efectiva' => ['required', 'date'],
        ];
    }
}
