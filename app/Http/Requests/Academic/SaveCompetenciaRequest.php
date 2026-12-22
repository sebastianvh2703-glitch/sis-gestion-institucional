<?php

declare(strict_types=1);

namespace App\Http\Requests\Academic;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SaveCompetenciaRequest extends AcademicRequest
{
    public function rules(): array
    {
        $institutionId = $this->institutionalId();
        $sedeId = $this->activeSedeId();
        $competencia = $this->route('competencia');
        $competenciaId = is_object($competencia) ? $competencia->id : $competencia;

        return [
            'area_id' => ['required', 'integer', Rule::exists('areas_curriculares', 'id')->where(fn ($query) => $query->whereIn('nivel_id', DB::table('niveles_educativos')->select('id')->where('sede_id', $sedeId)))],
            'codigo_siagie' => ['nullable', 'string', 'max:15', Rule::unique('competencias', 'codigo_siagie')->where('area_id', $this->input('area_id'))->ignore($competenciaId)],
            'nombre' => ['required', 'string', 'max:65535'],
            'descripcion' => ['nullable', 'string', 'max:65535'],
            'orden' => ['required', 'integer', 'min:1', 'max:255'],
            'activo' => ['required', 'boolean'],
        ];
    }
}
