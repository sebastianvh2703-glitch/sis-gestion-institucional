<?php

declare(strict_types=1);

namespace App\Http\Requests\Institutional;

use App\Models\PersonalInstitucional;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UpdatePersonalRequest extends InstitutionalRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');

        return parent::authorize() && $institution !== null && Gate::allows('managePersonal', $institution);
    }

    public function rules(): array
    {
        $institutionId = $this->institutionalId();
        $personal = $this->route('personal');
        $staffId = $personal instanceof PersonalInstitucional ? $personal->id : $personal;
        $userId = $personal instanceof PersonalInstitucional ? $personal->user_id : null;

        return [
            'sede_id' => ['required', 'integer', Rule::exists('sedes', 'id')->where('institucion_id', $institutionId)->where('activo', true)],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('institucion_id', $institutionId)->where('guard_name', 'web')],
            'tipo_documento' => ['required', Rule::in(['DNI', 'CE', 'PASAPORTE'])],
            'numero_documento' => ['required', 'string', 'max:20', Rule::unique('users', 'numero_documento')->ignore($userId)],
            'nombres' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['required', 'string', 'max:80'],
            'apellido_materno' => ['nullable', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'telefono_movil' => ['nullable', 'string', 'max:20'],
            'password_inicial' => ['nullable', 'string', 'min:10', 'max:100'],
            'codigo_empleado' => ['required', 'string', 'max:30', Rule::unique('personal_institucional', 'codigo_empleado')->ignore($staffId)->where(fn ($query) => $query->whereIn('sede_id', DB::table('sedes')->select('id')->where('institucion_id', $institutionId)))],
            'cargo' => ['required', 'string', 'max:100'],
            'especialidad_pedagogica' => ['nullable', 'string', 'max:150'],
            'tipo_contrato' => ['required', Rule::in(['planilla', 'locacion', 'parcial'])],
            'fecha_ingreso' => ['required', 'date'],
            'numero_colegiatura' => ['nullable', 'string', 'max:30'],
            'estado_laboral' => ['required', Rule::in(['activo', 'licencia', 'cesado'])],
            'ficha_medica_json' => ['nullable', 'array'],
            'ficha_medica_json.alergias' => ['nullable', 'string', 'max:1000'],
            'ficha_medica_json.grupo_sanguineo' => ['nullable', 'string', 'max:10'],
            'ficha_medica_json.contacto_emergencia' => ['nullable', 'string', 'max:120'],
            'ficha_medica_json.telefono_emergencia' => ['nullable', 'string', 'max:20'],
        ];
    }
}
