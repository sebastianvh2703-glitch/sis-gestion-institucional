<?php

declare(strict_types=1);

namespace App\Services\Enrollment;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\Apoderado;
use App\Models\Estudiante;
use App\Models\Institucion;
use App\Models\Role;
use App\Models\Sede;
use App\Models\AnioEscolar;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class StudentService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /** @return array{students: \Illuminate\Database\Eloquent\Collection, guardians: \Illuminate\Database\Eloquent\Collection} */
    public function listing(Institucion $institution, ?AnioEscolar $schoolYear): array
    {
        Gate::authorize('viewStudents', $institution);

        return [
            'students' => Estudiante::query()->forInstitution((int) $institution->id)
                ->select([
                    'id', 'institucion_id', 'codigo_estudiante_siagie', 'tipo_documento', 'numero_documento',
                    'nombres', 'apellido_paterno', 'apellido_materno', 'fecha_nacimiento', 'sexo', 'estado_general',
                ])
                ->withCount('apoderados')
                ->with([
                    'matriculas' => fn ($query) => $schoolYear
                        ? $query->where('anio_escolar_id', $schoolYear->id)->with('seccion.grado.nivel')
                        : $query->with('seccion.grado.nivel'),
                ])
                ->orderBy('apellido_paterno')->orderBy('apellido_materno')->orderBy('nombres')->get(),
            'guardians' => Apoderado::query()->forInstitution((int) $institution->id)
                ->orderBy('apellido_paterno')->orderBy('nombres')->get(),
        ];
    }

    public function find(Institucion $institution, int $studentId, ?AnioEscolar $schoolYear = null): Estudiante
    {
        Gate::authorize('viewStudents', $institution);
        $student = Estudiante::query()->forInstitution((int) $institution->id)
            ->with([
                'apoderados',
                'matriculas' => fn ($query) => $schoolYear
                    ? $query->where('anio_escolar_id', $schoolYear->id)->with('seccion.grado.nivel')
                    : $query->with('seccion.grado.nivel'),
            ])
            ->findOrFail($studentId);

        Gate::authorize('view', $student);

        return $student;
    }

    /** @param array<string, mixed> $data */
    public function create(Institucion $institution, Sede $sede, ?AnioEscolar $schoolYear, array $data): Estudiante
    {
        return DB::transaction(function () use ($institution, $sede, $schoolYear, $data): Estudiante {
            Gate::authorize('manageStudents', $institution);
            $this->assertWriteContext($institution, $sede, $schoolYear);
            $student = Estudiante::query()->create([
                ...Arr::only($data, [
                    'codigo_estudiante_siagie', 'tipo_documento', 'numero_documento', 'nombres',
                    'apellido_paterno', 'apellido_materno', 'fecha_nacimiento', 'sexo', 'foto_path', 'lengua_materna',
                    'religion', 'tiene_discapacidad', 'detalle_nee', 'ficha_medica_json', 'estado_general',
                ]),
                'institucion_id' => $institution->id,
            ]);
            $student->refresh();

            Gate::authorize('manage', $student);
            $this->syncGuardians($institution, $sede, $student, $data['apoderados'] ?? []);

            return $this->find($institution, (int) $student->id, $schoolYear);
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Institucion $institution, Sede $sede, ?AnioEscolar $schoolYear, int $studentId, array $data): Estudiante
    {
        return DB::transaction(function () use ($institution, $sede, $schoolYear, $studentId, $data): Estudiante {
            Gate::authorize('manageStudents', $institution);
            $student = Estudiante::query()->forInstitution((int) $institution->id)->lockForUpdate()->findOrFail($studentId);
            Gate::authorize('manage', $student);
            $this->assertWriteContext($institution, $sede, $schoolYear);
            if (($data['estado_general'] ?? 'activo') !== 'activo'
                && $student->matriculas()->whereIn('estado', ['pre_matriculado', 'matriculado'])->exists()) {
                throw new InstitutionalRuleViolation(
                    'Registra el retiro o traslado desde la matrícula para conservar la trazabilidad y liberar la vacante.',
                    'El estudiante tiene matrícula vigente',
                    422,
                );
            }
            $student->fill(Arr::only($data, [
                'codigo_estudiante_siagie', 'tipo_documento', 'numero_documento', 'nombres',
                'apellido_paterno', 'apellido_materno', 'fecha_nacimiento', 'sexo', 'foto_path', 'lengua_materna',
                'religion', 'tiene_discapacidad', 'detalle_nee', 'ficha_medica_json', 'estado_general',
            ]))->save();
            $this->syncGuardians($institution, $sede, $student, $data['apoderados'] ?? []);

            return $this->find($institution, (int) $student->id, $schoolYear);
        });
    }

    public function delete(Institucion $institution, int $studentId): void
    {
        DB::transaction(function () use ($institution, $studentId): void {
            Gate::authorize('manageStudents', $institution);
            $student = Estudiante::query()->forInstitution((int) $institution->id)->lockForUpdate()->findOrFail($studentId);
            Gate::authorize('manage', $student);

            if ($student->matriculas()->whereIn('estado', ['pre_matriculado', 'matriculado'])->exists()) {
                throw new InstitutionalRuleViolation(
                    'El estudiante tiene una matrícula vigente. Registra primero un retiro o traslado.',
                    'No se puede archivar al estudiante',
                    422,
                );
            }

            $student->delete();
            $this->auditLogger->log((int) $institution->id, (int) auth()->id(), 'ESTUDIANTE_ARCHIVADO', 'estudiantes', (int) $student->id,
                ['estado_general' => $student->estado_general], ['archivado' => true]);
        });
    }

    /** @param array<int, array<string, mixed>> $links */
    private function syncGuardians(Institucion $institution, Sede $sede, Estudiante $student, array $links): void
    {
        $bindings = [];
        $seenGuardianIds = [];
        $seenDocuments = [];
        $seenEmails = [];

        foreach ($links as $link) {
            $guardianId = isset($link['apoderado_id']) && $link['apoderado_id'] !== ''
                ? (int) $link['apoderado_id']
                : null;
            $new = is_array($link['nuevo'] ?? null) ? $link['nuevo'] : null;

            if (($guardianId === null) === ($new === null || $new === [])) {
                throw new InstitutionalRuleViolation(
                    'Cada vínculo debe seleccionar un apoderado existente o completar los datos para crear uno.',
                    'Apoderado incompleto',
                    422,
                );
            }

            if ($guardianId !== null) {
                if (isset($seenGuardianIds[$guardianId])) {
                    throw new InstitutionalRuleViolation('No repitas el mismo apoderado para este estudiante.', 'Vínculo duplicado', 422);
                }
                $seenGuardianIds[$guardianId] = true;
                $guardian = Apoderado::query()->forInstitution((int) $institution->id)->findOrFail($guardianId);
            } else {
                $document = (string) ($new['numero_documento'] ?? '');
                $email = mb_strtolower((string) ($new['email'] ?? ''));
                if (isset($seenDocuments[$document]) || isset($seenEmails[$email])) {
                    throw new InstitutionalRuleViolation('No repitas el documento ni el correo de un apoderado nuevo.', 'Datos duplicados', 422);
                }
                $seenDocuments[$document] = true;
                $seenEmails[$email] = true;
                $guardian = $this->createGuardian($institution, $sede, $new);
            }

            $bindings[(int) $guardian->id] = Arr::only($link, [
                'parentesco',
                'es_responsable_economico',
                'es_contacto_emergencia',
                'autorizado_recojo',
                'vive_con_estudiante',
            ]);
        }

        $student->apoderados()->sync($bindings);
    }

    /** @param array<string, mixed> $data */
    private function createGuardian(Institucion $institution, Sede $sede, array $data): Apoderado
    {
        $email = mb_strtolower(trim((string) $data['email']));
        $document = trim((string) $data['numero_documento']);
        $duplicate = User::withTrashed()->where(function ($query) use ($email, $document): void {
            $query->whereRaw('LOWER(email) = ?', [$email])->orWhere('numero_documento', $document);
        })->exists() || Apoderado::withTrashed()->where('institucion_id', $institution->id)
            ->where(function ($query) use ($email, $document): void {
                $query->whereRaw('LOWER(email) = ?', [$email])->orWhere('numero_documento', $document);
            })->exists();
        if ($duplicate) {
            throw new InstitutionalRuleViolation('El correo o documento del apoderado ya está registrado, incluso en una cuenta archivada.', 'Datos de apoderado duplicados', 422);
        }
        $role = Role::query()->where('institucion_id', $institution->id)
            ->where('name', 'padre_apoderado')->where('guard_name', 'web')->first();
        if ($role === null) {
            throw new InstitutionalRuleViolation(
                'La institución todavía no tiene el rol base padre_apoderado.',
                'No se puede crear la cuenta familiar',
                422,
            );
        }

        $fullName = trim(implode(' ', array_filter([
            $data['nombres'] ?? null,
            $data['apellido_paterno'] ?? null,
            $data['apellido_materno'] ?? null,
        ])));
        $user = User::query()->create([
            'name' => $fullName,
            'institucion_id' => $institution->id,
            'sede_default_id' => $sede->id,
            'tipo_documento' => $data['tipo_documento'],
            'numero_documento' => $data['numero_documento'],
            'nombres' => $data['nombres'],
            'apellido_paterno' => $data['apellido_paterno'],
            'apellido_materno' => $data['apellido_materno'] ?? null,
            'email' => $email,
            'telefono_movil' => $data['telefono_principal'] ?? null,
            'estado' => 'activo',
            'password' => $data['password'],
        ]);
        $user->es_superadmin = false;
        $user->save();
        $user->roles()->syncWithoutDetaching([$role->id]);

        return Apoderado::query()->create([
            'institucion_id' => $institution->id,
            'user_id' => $user->id,
            ...Arr::only($data, [
                'tipo_documento', 'numero_documento', 'nombres', 'apellido_paterno', 'apellido_materno',
                'parentesco_principal', 'ocupacion', 'centro_trabajo', 'telefono_principal',
                'telefono_emergencia', 'email', 'direccion',
            ]),
        ]);
    }

    private function assertWriteContext(Institucion $institution, Sede $sede, ?AnioEscolar $schoolYear): void
    {
        Sede::query()->where('institucion_id', $institution->id)->where('activo', true)->findOrFail($sede->id);

        if ($schoolYear !== null) {
            AnioEscolar::query()->where('institucion_id', $institution->id)
                ->where('estado', 'activo')->findOrFail($schoolYear->id);
        }
    }
}
