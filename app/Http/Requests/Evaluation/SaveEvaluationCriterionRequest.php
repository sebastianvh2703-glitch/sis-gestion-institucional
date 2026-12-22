<?php

declare(strict_types=1);

namespace App\Http\Requests\Evaluation;

use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveEvaluationCriterionRequest extends EvaluationRequest
{
    public function authorize(): bool
    {
        return parent::authorize()
            && $this->institution() !== null
            && Gate::allows('evaluation.manageCriteria', $this->institution());
    }

    public function rules(): array
    {
        $institutionId = $this->institution()?->id;
        $sedeId = $this->activeSede()?->id;
        $yearId = $this->activeYear()?->id;

        return [
            'malla_curricular_id' => [
                'required', 'integer',
                Rule::exists('malla_curricular', 'id')->where('anio_escolar_id', $yearId)
                    ->whereIn('grado_id', \Illuminate\Support\Facades\DB::table('grados')->select('id')->whereIn(
                        'nivel_id', \Illuminate\Support\Facades\DB::table('niveles_educativos')->select('id')->where('sede_id', $sedeId),
                    )),
            ],
            'competencia_id' => ['required', 'integer', Rule::exists('competencias', 'id')->whereIn(
                'area_id', \Illuminate\Support\Facades\DB::table('areas_curriculares')->select('id')->whereIn(
                    'nivel_id', \Illuminate\Support\Facades\DB::table('niveles_educativos')->select('id')->where('sede_id', $sedeId),
                ),
            )],
            'periodo_id' => ['required', 'integer', Rule::exists('periodos_evaluacion', 'id')->where('anio_escolar_id', $yearId)],
            'tipo_matriz' => ['required', Rule::in(['academico', 'conducta', 'tutoria', 'padres'])],
            'nombre' => ['required', 'string', 'max:255'],
            'peso_porcentual' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'orden' => ['required', 'integer', 'min:1', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $meshId = $this->integer('malla_curricular_id');
            $competencyId = $this->integer('competencia_id');
            if ($meshId && $competencyId) {
                $mesh = \App\Models\MallaCurricular::query()->find($meshId);
                $competency = \App\Models\Competencia::query()->with('area')->find($competencyId);
                if ($mesh !== null && $competency !== null && (int) $mesh->area_id !== (int) $competency->area_id) {
                    $validator->errors()->add('competencia_id', 'La competencia debe pertenecer al área de la malla seleccionada.');
                }
            }
        });
    }
}
