<?php

declare(strict_types=1);

namespace App\Http\Requests\Institutional;

use App\Models\Institucion;
use App\Models\AnioEscolar;
use App\Models\PeriodoEvaluacion;
use App\Models\Sede;
use Illuminate\Foundation\Http\FormRequest;

abstract class InstitutionalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $institution = $this->attributes->get('institution');

        if ($user === null || ! $institution instanceof Institucion) {
            return false;
        }

        if (! $user->es_superadmin && (int) $user->institucion_id !== (int) $institution->id) {
            return false;
        }

        $routeSede = $this->route('sede');
        if ($routeSede instanceof Sede && (int) $routeSede->institucion_id !== (int) $institution->id) {
            return false;
        }

        $routeYear = $this->route('anioEscolar');
        if ($routeYear instanceof AnioEscolar && (int) $routeYear->institucion_id !== (int) $institution->id) {
            return false;
        }

        $routePeriod = $this->route('periodo');
        if ($routePeriod instanceof PeriodoEvaluacion
            && ! $routePeriod->anioEscolar()->where('institucion_id', $institution->id)->exists()) {
            return false;
        }

        return true;
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'max.string' => 'El campo :attribute no debe exceder :max caracteres.',
            'max.file' => 'El archivo :attribute no debe superar :max KB.',
            'email' => 'Ingresa un correo electrónico válido.',
            'in' => 'El valor seleccionado para :attribute no es válido.',
            'timezone' => 'Selecciona una zona horaria válida.',
            'integer' => 'El campo :attribute debe ser un número entero.',
            'between.integer' => 'El campo :attribute debe estar entre :min y :max.',
            'boolean' => 'El campo :attribute debe ser verdadero o falso.',
            'date' => 'El campo :attribute debe ser una fecha válida.',
            'after_or_equal' => 'La fecha de :attribute debe ser igual o posterior a :date.',
            'unique' => 'El valor de :attribute ya está registrado en esta institución.',
            'regex' => 'El campo :attribute debe contener seis dígitos.',
            'image' => 'El logotipo debe ser un archivo de imagen.',
            'mimes' => 'El logotipo debe estar en formato PNG, JPG o WebP.',
        ];
    }

    public function attributes(): array
    {
        return [
            'razon_social' => 'razón social',
            'nombre_comercial' => 'nombre comercial',
            'codigo_modular_general' => 'código modular general',
            'direccion_fiscal' => 'dirección fiscal',
            'telefono' => 'teléfono',
            'email_contacto' => 'correo de contacto',
            'configuracion.moneda' => 'moneda',
            'configuracion.zona_horaria' => 'zona horaria',
            'configuracion.redondeo' => 'redondeo',
            'logo' => 'logotipo',
            'codigo_local' => 'código local',
            'nombre' => 'nombre',
            'ubigeo' => 'UBIGEO',
            'anio' => 'año escolar',
            'fecha_inicio' => 'fecha de inicio',
            'fecha_fin' => 'fecha de fin',
            'tipo_periodo' => 'tipo de período',
            'numero_orden' => 'orden del período',
        ];
    }

    protected function institutionalId(): ?int
    {
        $institution = $this->attributes->get('institution');

        return $institution instanceof Institucion ? (int) $institution->id : null;
    }
}
