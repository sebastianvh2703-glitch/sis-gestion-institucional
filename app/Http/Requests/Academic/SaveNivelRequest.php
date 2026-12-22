<?php

declare(strict_types=1);

namespace App\Http\Requests\Academic;

use Illuminate\Validation\Rule;

class SaveNivelRequest extends AcademicRequest
{
    public function rules(): array
    {
        $id = $this->route('nivel');
        $sedeId = $this->activeSedeId();

        return [
            'codigo_modular' => ['required', 'string', 'max:15', Rule::unique('niveles_educativos', 'codigo_modular')->where('sede_id', $sedeId)->ignore($id)],
            'nombre' => ['required', Rule::in(['Inicial', 'Primaria', 'Secundaria'])],
            'tipo_calificacion' => ['required', Rule::in(['literal', 'vigesimal', 'mixto'])],
            'activo' => ['required', 'boolean'],
        ];
    }
}
