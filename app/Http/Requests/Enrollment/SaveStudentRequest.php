<?php

declare(strict_types=1);

namespace App\Http\Requests\Enrollment;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveStudentRequest extends EnrollmentRequest
{
    public function rules(): array
    {
        $student = $this->route('estudiante');
        $studentId = is_object($student) ? $student->id : $student;
        $institutionId = $this->institutionalId();

        return [
            'codigo_estudiante_siagie' => ['nullable', 'string', 'max:20', Rule::unique('estudiantes', 'codigo_estudiante_siagie')->ignore($studentId)],
            'tipo_documento' => ['required', Rule::in(['DNI', 'CE', 'PASAPORTE'])],
            'numero_documento' => ['required', 'string', 'max:20', Rule::unique('estudiantes', 'numero_documento')->ignore($studentId)],
            'nombres' => ['required', 'string', 'max:120'],
            'apellido_paterno' => ['required', 'string', 'max:80'],
            'apellido_materno' => ['nullable', 'string', 'max:80'],
            'fecha_nacimiento' => ['required', 'date', 'before:today'],
            'sexo' => ['required', Rule::in(['M', 'F'])],
            'foto_path' => ['nullable', 'string', 'max:255'],
            'lengua_materna' => ['nullable', 'string', 'max:80'],
            'religion' => ['nullable', 'string', 'max:80'],
            'tiene_discapacidad' => ['required', 'boolean'],
            'detalle_nee' => ['nullable', 'string', 'max:10000'],
            'ficha_medica_json' => ['nullable', 'array'],
            'ficha_medica_json.alergias' => ['nullable', 'string', 'max:2000'],
            'ficha_medica_json.grupo_sanguineo' => ['nullable', 'string', 'max:10'],
            'ficha_medica_json.seguro_medico' => ['nullable', 'string', 'max:120'],
            'ficha_medica_json.observaciones' => ['nullable', 'string', 'max:2000'],
            'estado_general' => ['required', Rule::in(['activo', 'retirado', 'trasladado', 'egresado'])],
            'apoderados' => ['required', 'array', 'min:1', 'max:6'],
            'apoderados.*' => ['required', 'array'],
            'apoderados.*.apoderado_id' => [
                'nullable',
                'integer',
                Rule::exists('apoderados', 'id')->where('institucion_id', $institutionId)->whereNull('deleted_at'),
            ],
            'apoderados.*.parentesco' => ['required', Rule::in(['padre', 'madre', 'tutor_legal', 'otro'])],
            'apoderados.*.es_responsable_economico' => ['required', 'boolean'],
            'apoderados.*.es_contacto_emergencia' => ['required', 'boolean'],
            'apoderados.*.autorizado_recojo' => ['required', 'boolean'],
            'apoderados.*.vive_con_estudiante' => ['required', 'boolean'],
            'apoderados.*.nuevo' => ['nullable', 'array'],
            'apoderados.*.nuevo.tipo_documento' => ['required_with:apoderados.*.nuevo', Rule::in(['DNI', 'CE', 'PASAPORTE'])],
            'apoderados.*.nuevo.numero_documento' => [
                'required_with:apoderados.*.nuevo',
                'string',
                'max:20',
                Rule::unique('apoderados', 'numero_documento'),
                Rule::unique('users', 'numero_documento'),
            ],
            'apoderados.*.nuevo.nombres' => ['required_with:apoderados.*.nuevo', 'string', 'max:120'],
            'apoderados.*.nuevo.apellido_paterno' => ['required_with:apoderados.*.nuevo', 'string', 'max:80'],
            'apoderados.*.nuevo.apellido_materno' => ['nullable', 'string', 'max:80'],
            'apoderados.*.nuevo.email' => [
                'required_with:apoderados.*.nuevo', 'email', 'max:150', 'unique:users,email',
                Rule::unique('apoderados', 'email')->where('institucion_id', $institutionId),
            ],
            'apoderados.*.nuevo.password' => ['required_with:apoderados.*.nuevo', 'string', 'min:10', 'max:72'],
            'apoderados.*.nuevo.telefono_principal' => ['required_with:apoderados.*.nuevo', 'string', 'max:30'],
            'apoderados.*.nuevo.telefono_emergencia' => ['nullable', 'string', 'max:30'],
            'apoderados.*.nuevo.parentesco_principal' => ['required_with:apoderados.*.nuevo', 'string', 'max:30'],
            'apoderados.*.nuevo.ocupacion' => ['nullable', 'string', 'max:120'],
            'apoderados.*.nuevo.centro_trabajo' => ['nullable', 'string', 'max:150'],
            'apoderados.*.nuevo.direccion' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $seenGuardianIds = [];
            $seenDocuments = [];
            $seenEmails = [];

            foreach ((array) $this->input('apoderados', []) as $index => $link) {
                if (! is_array($link)) {
                    continue;
                }

                $hasExisting = filled($link['apoderado_id'] ?? null);
                $guardianId = (string) ($link['apoderado_id'] ?? '');
                $hasNew = is_array($link['nuevo'] ?? null) && count(array_filter(
                    $link['nuevo'], static fn (mixed $value): bool => filled($value),
                )) > 0;

                if ($hasExisting) {
                    if (isset($seenGuardianIds[$guardianId])) {
                        $validator->errors()->add("apoderados.{$index}.apoderado_id", 'No repitas el mismo apoderado en esta ficha.');
                    }
                    $seenGuardianIds[$guardianId] = true;
                }

                if ($hasNew) {
                    $document = trim((string) ($link['nuevo']['numero_documento'] ?? ''));
                    $email = mb_strtolower(trim((string) ($link['nuevo']['email'] ?? '')));
                    if ($document !== '' && isset($seenDocuments[$document])) {
                        $validator->errors()->add("apoderados.{$index}.nuevo.numero_documento", 'No repitas el documento de otro apoderado nuevo.');
                    }
                    if ($email !== '' && isset($seenEmails[$email])) {
                        $validator->errors()->add("apoderados.{$index}.nuevo.email", 'No repitas el correo de otro apoderado nuevo.');
                    }
                    if ($document !== '') $seenDocuments[$document] = true;
                    if ($email !== '') $seenEmails[$email] = true;
                }

                if ($hasExisting === $hasNew) {
                    $validator->errors()->add(
                        "apoderados.{$index}.apoderado_id",
                        'Selecciona un apoderado existente o completa los datos de uno nuevo, pero no ambos.',
                    );
                }
            }
        });
    }
}
