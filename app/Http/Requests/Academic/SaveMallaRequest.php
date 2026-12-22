<?php

declare(strict_types=1);

namespace App\Http\Requests\Academic;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SaveMallaRequest extends AcademicRequest
{
    public function rules(): array
    {
        $sedeId = $this->activeSedeId();
        $yearId = $this->activeYearId();
        $mallaId = $this->route('malla');

        return [
            'grado_id' => ['required', 'integer', Rule::exists('grados', 'id')->where(fn ($query) => $query->whereIn('nivel_id', DB::table('niveles_educativos')->select('id')->where('sede_id', $sedeId)))],
            'area_id' => [
                'required', 'integer',
                Rule::exists('areas_curriculares', 'id')->where(fn ($query) => $query->whereIn('nivel_id', DB::table('niveles_educativos')->select('id')->where('sede_id', $sedeId))),
                Rule::unique('malla_curricular', 'area_id')->where('anio_escolar_id', $yearId)
                    ->where('grado_id', $this->input('grado_id'))->ignore($mallaId),
            ],
            'horas_semanales' => ['required', 'integer', 'min:1', 'max:60'],
            'peso_area' => ['required', 'numeric', 'between:0,100'],
            'se_promedia' => ['required', 'boolean'],
        ];
    }
}
