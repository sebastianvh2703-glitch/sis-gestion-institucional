<?php

declare(strict_types=1);

namespace App\Http\Requests\Academic;

use App\Models\Seccion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SaveSeccionRequest extends AcademicRequest
{
    public function rules(): array
    {
        $institutionId = $this->institutionalId();
        $yearId = $this->activeYearId();
        $sedeId = $this->activeSedeId();
        $section = $this->route('seccion');
        $sectionId = $section instanceof Seccion ? $section->id : $section;

        return [
            'grado_id' => ['required', 'integer', Rule::exists('grados', 'id')->where(fn ($query) => $query->whereIn('nivel_id', DB::table('niveles_educativos')->select('id')->where('sede_id', $sedeId)))],
            'tutor_id' => ['nullable', 'integer', Rule::exists('personal_institucional', 'id')->where(fn ($query) => $query->whereIn('sede_id', DB::table('sedes')->select('id')->where('institucion_id', $institutionId)))->whereNull('deleted_at')],
            'nombre' => ['required', 'string', 'max:60', Rule::unique('secciones', 'nombre')->where('anio_escolar_id', $yearId)->where('grado_id', $this->input('grado_id'))->ignore($sectionId)],
            'aforo_maximo' => ['required', 'integer', 'min:1', 'max:65535'],
            'turno' => ['required', Rule::in(['manana', 'tarde'])],
            'aula_fisica' => ['nullable', 'string', 'max:80'],
            'google_classroom_id' => ['nullable', 'string', 'max:191'],
            'activo' => ['required', 'boolean'],
        ];
    }
}
