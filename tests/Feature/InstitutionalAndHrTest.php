<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\PersonalCapacitacion;
use App\Models\PersonalInstitucional;
use App\Models\Estudiante;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class InstitutionalAndHrTest extends DemoFeatureTestCase
{
    public function test_login_accepts_email_and_dni_and_rejects_suspended_accounts(): void
    {
        $this->post('/login', ['identifier' => $this->director->email, 'password' => 'Demo2026!'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->director);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->post('/login', ['identifier' => $this->teacher->numero_documento, 'password' => 'Demo2026!'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->teacher);

        $suspended = $this->director->replicate();
        $suspended->email = 'suspendido@innova-ebr.demo';
        $suspended->numero_documento = '79990090';
        $suspended->estado = 'suspendido';
        $suspended->save();
        $this->post('/logout');
        $this->post('/login', ['identifier' => $suspended->email, 'password' => 'Demo2026!'])
            ->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_principal_site_cannot_be_archived_and_a_second_active_year_is_blocked(): void
    {
        $this->actingAs($this->director);
        $this->deleteJson("/institucional/sedes/{$this->mainSite->id}")->assertUnprocessable();

        $this->postJson('/institucional/anios-escolares', [
            'anio' => 2027, 'nombre' => 'Año Escolar 2027', 'fecha_inicio' => '2027-01-01',
            'fecha_fin' => '2027-12-31', 'permitir_notas_extemporaneas' => false,
        ])->assertCreated();
        $nextYear = AnioEscolar::query()->where('institucion_id', $this->institution->id)->where('anio', 2027)->firstOrFail();

        $this->assertSame('planificacion', $nextYear->estado);
        $this->patchJson("/institucional/anios-escolares/{$nextYear->id}/activar")->assertUnprocessable();
        $this->assertSame(1, AnioEscolar::query()->where('institucion_id', $this->institution->id)->where('estado', 'activo')->count());
    }

    public function test_staff_creation_is_atomic_and_a_director_cannot_suspend_or_delete_self(): void
    {
        $this->actingAs($this->director);
        $payload = $this->staffPayload('Nuevo', 'Colaborador', '79990111', 'nuevo.colaborador@innova-ebr.demo', 'DOC-QA-301');
        $response = $this->postJson('/administracion/personal', $payload)->assertCreated();
        $staffId = (int) $response->json('data.id');
        $staff = PersonalInstitucional::query()->with('user')->findOrFail($staffId);

        $this->assertDatabaseHas('users', ['id' => $staff->user_id, 'institucion_id' => $this->institution->id]);
        $this->assertDatabaseHas('personal_institucional', ['id' => $staffId, 'sede_id' => $this->mainSite->id]);
        $this->assertDatabaseHas('model_has_roles', [
            'model_id' => $staff->user_id, 'model_type' => User::class, 'role_id' => $this->role('docente')->id,
        ]);

        $selfUpdate = $this->staffPayload(
            $this->director->nombres, $this->director->apellido_paterno, $this->director->numero_documento,
            $this->director->email, $this->directorStaff->codigo_empleado, 'licencia', $this->role('promotor_director')->id,
        );
        $this->putJson("/administracion/personal/{$this->directorStaff->id}", $selfUpdate)->assertForbidden();
        $this->deleteJson("/administracion/personal/{$this->directorStaff->id}")->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $this->director->id, 'estado' => 'activo', 'deleted_at' => null]);
    }

    public function test_training_certificate_is_private_and_tenant_scoped(): void
    {
        Storage::fake('local');
        $this->actingAs($this->director);
        $training = $this->directorStaff->capacitaciones()->create([
            'titulo' => 'Protección escolar', 'institucion_emisora' => 'Centro EBR',
            'horas_lectivas' => 20, 'fecha_obtencion' => '2026-10-01', 'archivo_certificado_path' => 'personal/certificados/demo.pdf',
        ]);
        Storage::disk('local')->put('personal/certificados/demo.pdf', '%PDF-1.4 demo');

        $this->actingAs($this->teacher)
            ->get("/administracion/personal/{$this->directorStaff->id}/capacitaciones/{$training->id}/certificado")
            ->assertForbidden();

        $this->actingAs($this->superAdmin)->postJson('/saas/instituciones', $this->onboardingPayload())->assertCreated();
        $institutionB = Institucion::query()->where('ruc', '20609988777')->firstOrFail();
        $siteB = $institutionB->sedes()->firstOrFail();
        $directorB = User::query()->where('email', 'directora+b@colegio.demo')->firstOrFail();
        $staffB = PersonalInstitucional::query()->where('user_id', $directorB->id)->firstOrFail();
        $certificateB = PersonalCapacitacion::query()->create([
            'personal_id' => $staffB->id, 'titulo' => 'Certificado privado', 'archivo_certificado_path' => 'personal/certificados/b.pdf',
        ]);
        Storage::disk('local')->put('personal/certificados/b.pdf', '%PDF-1.4 tenant b');

        $this->actingAs($this->director)
            ->get("/administracion/personal/{$staffB->id}/capacitaciones/{$certificateB->id}/certificado")
            ->assertNotFound();
    }

    public function test_student_health_fields_are_encrypted_at_rest_and_read_transparently(): void
    {
        $student = $this->enrollmentForLevel('Inicial')->estudiante;
        $student->update([
            'detalle_nee' => 'Acompañamiento de lenguaje confidencial',
            'ficha_medica_json' => ['alergias' => ['dato médico reservado'], 'grupo_sanguineo' => 'O+'],
        ]);

        $raw = DB::table('estudiantes')->where('id', $student->id)->first();
        $this->assertIsString($raw->detalle_nee);
        $this->assertStringNotContainsString('Acompañamiento de lenguaje', $raw->detalle_nee);
        $this->assertSame('Acompañamiento de lenguaje confidencial', Crypt::decryptString($raw->detalle_nee));
        $this->assertStringNotContainsString('dato médico reservado', $raw->ficha_medica_json);
        $this->assertSame(['alergias' => ['dato médico reservado'], 'grupo_sanguineo' => 'O+'], $student->fresh()->ficha_medica_json);

        DB::table('estudiantes')->where('id', $student->id)->update([
            'detalle_nee' => 'Dato legado en texto plano',
            'ficha_medica_json' => json_encode(['observacion' => 'legado'], JSON_THROW_ON_ERROR),
        ]);
        $legacy = Estudiante::query()->findOrFail($student->id);
        $this->assertSame('Dato legado en texto plano', $legacy->detalle_nee);
        $this->assertSame(['observacion' => 'legado'], $legacy->ficha_medica_json);
    }

    public function test_authenticated_password_change_validates_current_password_and_audits_success(): void
    {
        $this->actingAs($this->director)->get('/cuenta/seguridad')->assertOk();
        $invalid = [
            'current_password' => 'Incorrecta2026!', 'password' => 'NuevaClave2027!',
            'password_confirmation' => 'NuevaClave2027!',
        ];
        $this->putJson('/cuenta/contrasena', $invalid)->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->assertTrue(Hash::check('Demo2026!', $this->director->fresh()->password));

        $this->putJson('/cuenta/contrasena', [
            'current_password' => 'Demo2026!', 'password' => 'NuevaClave2027!',
            'password_confirmation' => 'NuevaClave2027!',
        ])->assertOk()->assertJsonPath('success', true);
        $this->assertTrue(Hash::check('NuevaClave2027!', $this->director->fresh()->password));
        $this->assertDatabaseHas('auditoria_sistema', [
            'institucion_id' => $this->institution->id, 'user_id' => $this->director->id,
            'accion' => 'CAMBIO_CONTRASENA', 'tabla_afectada' => 'users',
        ]);
    }

    /** @return array<string, mixed> */
    private function staffPayload(
        string $firstName,
        string $lastName,
        string $document,
        string $email,
        string $staffCode,
        string $employmentState = 'activo',
        ?int $roleId = null,
    ): array {
        return [
            'sede_id' => $this->mainSite->id, 'role_id' => $roleId ?? $this->role('docente')->id,
            'tipo_documento' => 'DNI', 'numero_documento' => $document,
            'nombres' => $firstName, 'apellido_paterno' => $lastName, 'email' => $email,
            'password_inicial' => 'Inicial2026!Pass', 'codigo_empleado' => $staffCode,
            'cargo' => 'Docente de aula', 'tipo_contrato' => 'planilla', 'fecha_ingreso' => '2026-03-01',
            'estado_laboral' => $employmentState,
        ];
    }
}
