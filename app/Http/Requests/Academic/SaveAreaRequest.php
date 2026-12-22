<?php

declare(strict_types=1);

namespace App\Http\Requests\Academic;

use Illuminate\Validation\Rule;

class SaveAreaRequest extends AcademicRequest
{
    public function rules(): array
    {
        $area = $this->route('area');
        $areaId = is_object($area) ? $area->id : $area;
        $sedeId = $this->activeSedeId();

        return [
            'nivel_id' => ['required', 'integer', Rule::exists('niveles_educativos', 'id')->where('sede_id', $sedeId)],
            'codigo_siagie' => ['required', 'string', 'max:15', Rule::unique('areas_curriculares', 'codigo_siagie')->where('nivel_id', $this->input('nivel_id'))->ignore($areaId)],
            'nombre' => ['required', 'string', 'max:150', Rule::unique('areas_curriculares', 'nombre')->where('nivel_id', $this->input('nivel_id'))->ignore($areaId)],
            'abreviatura' => ['required', 'string', 'max:10'],
            'es_oficial_minedu' => ['required', 'boolean'],
            'orden_libreta' => ['required', 'integer', 'min:1', 'max:255'],
        ];
    }
}
