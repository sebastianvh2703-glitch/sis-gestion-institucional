<?php

declare(strict_types=1);

namespace App\Http\Requests\Academic;

use Illuminate\Validation\Rule;

class SaveGradoRequest extends AcademicRequest
{
    public function rules(): array
    {
        $levelId = (int) $this->route('nivel');
        $gradeId = $this->route('grado');

        return [
            'codigo_siagie' => ['required', 'string', 'max:10', Rule::unique('grados', 'codigo_siagie')->where('nivel_id', $levelId)->ignore($gradeId)],
            'nombre' => ['required', 'string', 'max:80'],
            'orden' => ['required', 'integer', 'min:1', 'max:255', Rule::unique('grados', 'orden')->where('nivel_id', $levelId)->ignore($gradeId)],
            'edad_normativa' => ['required', 'integer', 'min:3', 'max:18'],
        ];
    }
}
