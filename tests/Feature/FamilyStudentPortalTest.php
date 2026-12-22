<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ComprobanteElectronico;
use App\Models\Apoderado;
use App\Models\Estudiante;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\PagoDetalle;
use App\Models\PagoRecibo;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class FamilyStudentPortalTest extends DemoFeatureTestCase
{
    public function test_portal_demo_students_grades_attendance_and_receipts_are_seeded_idempotently(): void
    {
        $counts = [
            'grades' => DB::table('calificaciones_competencia_periodo')->whereIn('matricula_id',
                Matricula::query()->forInstitution((int) $this->institution->id)->pluck('id'))->count(),
            'attendance' => DB::table('asistencias')->whereIn('matricula_id',
                Matricula::query()->forInstitution((int) $this->institution->id)->pluck('id'))->count(),
            'receipts' => DB::table('pagos_recibos')->where('numero_operacion_interna', 'DEMO-REC-2026-0001')->count(),
        ];

        $this->seed();

        $this->assertSame(2, $this->guardian->estudiantes()->whereHas('matriculas', fn ($query) => $query
            ->where('anio_escolar_id', $this->schoolYear->id)->where('estado', 'matriculado'))->count());
        $this->assertSame($counts['grades'], DB::table('calificaciones_competencia_periodo')->whereIn('matricula_id',
            Matricula::query()->forInstitution((int) $this->institution->id)->pluck('id'))->count());
        $this->assertSame($counts['attendance'], DB::table('asistencias')->whereIn('matricula_id',
            Matricula::query()->forInstitution((int) $this->institution->id)->pluck('id'))->count());
        $this->assertSame($counts['receipts'], DB::table('pagos_recibos')->where('numero_operacion_interna', 'DEMO-REC-2026-0001')->count());
    }

    public function test_guardian_can_see_multiple_linked_children_consolidated_grades_attendance_and_account(): void
    {
        $this->subscription('pro');
        $this->actingAs($this->guardianUser);

        $this->get('/portal/notas')->assertOk()
            ->assertSee('Valentina Quispe Ramos')
            ->assertSee('Thiago Salazar Mendoza')
            ->assertSee('Logro esperado')
            ->assertSee('Comunicación');
        $this->assertSame(2, $this->guardian->estudiantes()->whereHas('matriculas', fn ($query) => $query
            ->where('anio_escolar_id', $this->schoolYear->id)->where('estado', 'matriculado'))->count());

        $attendance = $this->get('/portal/asistencia')->assertOk()
            ->assertSee('Registro diario')->assertSee('Tardanza justificada')->assertSee('Falta justificada');
        $this->assertNotEmpty($attendance->getContent());

        $account = $this->get('/portal/estado-cuenta')->assertOk()
            ->assertSee('Pensión Marzo 2026')->assertSee('Pagos y comprobantes')
            ->assertSee('B001-26000001')->assertSee('Ticket');
        $this->assertNotEmpty($account->getContent());

        $receipt = ComprobanteElectronico::query()->where('serie', 'B001')->firstOrFail();
        $this->get('/portal/estado-cuenta/comprobantes/'.$receipt->id.'/ticket')->assertOk()
            ->assertSee('Total pagado')->assertSee('IGV')->assertSee('150.00');
    }

    public function test_student_can_view_only_their_own_academic_portal_and_never_financial_data(): void
    {
        $this->subscription('pro');
        $student = User::query()->where('email', 'estudiante.luciana@innova-ebr.demo')->firstOrFail();
        $enrollment = $this->enrollmentForLevel('Secundaria');

        $this->actingAs($student)->get('/portal/notas')->assertOk()
            ->assertSee('Luciana Fernández Rojas')->assertSee('Ciencia y Tecnología');
        $this->actingAs($student)->get('/portal/notas/'.$enrollment->id.'/libreta')->assertOk()
            ->assertSee('Libreta de aprendizaje')->assertSee('Escala de logro EBR');
        $ownSibling = $this->enrollmentForLevel('Inicial');
        $this->actingAs($student)->get('/portal/notas?estudiante_id='.$ownSibling->estudiante_id)->assertForbidden();
        $this->actingAs($student)->get('/portal/notas/'.$ownSibling->id.'/libreta')->assertForbidden();
        $this->actingAs($student)->get('/portal/estado-cuenta')->assertForbidden();
        $this->actingAs($student)->get('/portal/estado-cuenta/comprobantes/1/ticket')->assertForbidden();
    }

    public function test_family_cannot_access_an_unlinked_student_other_family_receipt_or_other_tenant(): void
    {
        $this->subscription('pro');
        $unlinkedEnrollment = $this->enrollmentForLevel('Secundaria');
        $this->actingAs($this->guardianUser)
            ->get('/portal/notas?estudiante_id='.$unlinkedEnrollment->estudiante_id)->assertForbidden();
        $this->actingAs($this->guardianUser)
            ->get('/portal/notas/'.$unlinkedEnrollment->id.'/libreta')->assertForbidden();

        $otherGuardian = $unlinkedEnrollment->estudiante->apoderados()->firstOrFail();
        $charge = $unlinkedEnrollment->cuentasPorCobrar()->firstOrFail();
        $payment = PagoRecibo::query()->create([
            'sede_id' => $this->mainSite->id,
            'caja_id' => null,
            'apoderado_pagador_id' => $otherGuardian->id,
            'numero_operacion_interna' => 'PORTAL-OTHER-FAMILY-0001',
            'fecha_pago' => '2026-12-11 11:00:00',
            'metodo_pago' => 'efectivo',
            'banco_origen' => null,
            'numero_operacion_bancaria' => null,
            'monto_pagado' => '25.00',
            'estado' => 'procesado',
            'usuario_registro_id' => $this->director->id,
        ]);
        PagoDetalle::query()->create([
            'pago_id' => $payment->id,
            'cuenta_por_cobrar_id' => $charge->id,
            'monto_aplicado' => '25.00',
        ]);
        $receipt = ComprobanteElectronico::query()->create([
            'pago_id' => $payment->id,
            'tipo_comprobante' => 'boleta',
            'serie' => 'B002',
            'correlativo' => 1,
            'cliente_tipo_doc' => $otherGuardian->tipo_documento,
            'cliente_num_doc' => $otherGuardian->numero_documento,
            'cliente_nombre_razon' => $otherGuardian->nombres.' '.$otherGuardian->apellido_paterno,
            'cliente_direccion' => null,
            'subtotal' => '25.00',
            'igv' => '0.00',
            'total' => '25.00',
            'estado_sunat' => 'pendiente_envio',
        ]);
        $this->actingAs($this->guardianUser)
            ->get('/portal/estado-cuenta/comprobantes/'.$receipt->id.'/ticket')->assertForbidden();

        $institutionB = Institucion::query()->create([
            'ruc' => '20608887766',
            'razon_social' => 'Institución B S.A.C.',
            'nombre_comercial' => 'Colegio B',
            'activo' => true,
        ]);
        $studentB = Estudiante::query()->create([
            'institucion_id' => $institutionB->id,
            'user_id' => null,
            'codigo_estudiante_siagie' => 'TENANT-B-001',
            'tipo_documento' => 'DNI',
            'numero_documento' => '99000001',
            'nombres' => 'Estudiante',
            'apellido_paterno' => 'ColegioB',
            'apellido_materno' => null,
            'fecha_nacimiento' => '2015-01-01',
            'sexo' => 'F',
            'estado_general' => 'activo',
        ]);
        $this->actingAs($this->guardianUser)
            ->get('/portal/notas?estudiante_id='.$studentB->id)->assertForbidden();

        $siteB = Sede::query()->create([
            'institucion_id' => $institutionB->id,
            'codigo_local' => '8800001',
            'nombre' => 'Sede Colegio B',
            'direccion' => 'Dirección B',
            'es_principal' => true,
            'activo' => true,
        ]);
        $rosaReceipt = ComprobanteElectronico::query()->where('serie', 'B001')->firstOrFail();
        $rosaReceipt->pago()->update(['sede_id' => $siteB->id]);
        $this->actingAs($this->guardianUser)
            ->get('/portal/estado-cuenta/comprobantes/'.$rosaReceipt->id.'/ticket')->assertForbidden();
    }

    public function test_another_guardian_linked_to_the_same_student_can_open_the_family_receipt(): void
    {
        $this->subscription('pro');
        $receipt = ComprobanteElectronico::query()->where('serie', 'B001')->firstOrFail();
        $receipt->load('pago.detalles.cuenta.matricula.estudiante');
        $secondaryUser = User::query()->create([
            'name' => 'María Ramos', 'institucion_id' => $this->institution->id, 'sede_default_id' => $this->mainSite->id,
            'tipo_documento' => 'DNI', 'numero_documento' => '74440001', 'nombres' => 'María',
            'apellido_paterno' => 'Ramos', 'email' => 'maria.ramos.secondary@innova-ebr.demo',
            'estado' => 'activo', 'password' => 'Familia2026!Clave',
        ]);
        $secondaryUser->roles()->sync([$this->role('padre_apoderado')->id]);
        $secondaryGuardian = Apoderado::query()->create([
            'institucion_id' => $this->institution->id, 'user_id' => $secondaryUser->id,
            'tipo_documento' => 'DNI', 'numero_documento' => '74440001', 'nombres' => 'María',
            'apellido_paterno' => 'Ramos', 'email' => 'maria.ramos.secondary@innova-ebr.demo',
            'parentesco_principal' => 'madre', 'telefono_principal' => '+51 900 222 111',
        ]);
        $students = $receipt->pago->detalles->map(fn (PagoDetalle $detail) => $detail->cuenta?->matricula?->estudiante)
            ->filter()->unique('id');
        foreach ($students as $student) {
            $student->apoderados()->attach($secondaryGuardian->id, [
                'parentesco' => 'madre', 'es_responsable_economico' => false,
                'es_contacto_emergencia' => true, 'autorizado_recojo' => true, 'vive_con_estudiante' => true,
            ]);
        }

        $this->actingAs($secondaryUser)->get('/portal/estado-cuenta/comprobantes/'.$receipt->id.'/ticket')->assertOk()
            ->assertSee('Total pagado')->assertSee($receipt->serie);
    }

    public function test_family_keeps_read_access_to_a_withdrawn_students_portal_records(): void
    {
        $this->subscription('pro');
        $enrollment = $this->enrollmentForLevel('Inicial');
        $enrollment->update(['estado' => 'retirado']);
        $enrollment->estudiante->update(['estado_general' => 'retirado']);

        $this->actingAs($this->guardianUser)->get('/portal/notas?estudiante_id='.$enrollment->estudiante_id)->assertOk()
            ->assertSee($enrollment->estudiante->nombres);
        $this->get('/portal/notas/'.$enrollment->id.'/libreta')->assertOk()
            ->assertSee('Libreta de aprendizaje');
        $this->get('/portal/estado-cuenta?estudiante_id='.$enrollment->estudiante_id)->assertOk()
            ->assertSee('Estado de cuenta');
    }

    public function test_plan_gating_keeps_notes_in_basic_and_requires_pro_for_attendance_and_family_account(): void
    {
        $this->subscription('basico');
        $this->actingAs($this->guardianUser)->get('/portal/notas')->assertOk();
        $this->actingAs($this->guardianUser)->get('/portal/asistencia')->assertForbidden();
        $this->actingAs($this->guardianUser)->get('/portal/estado-cuenta')->assertForbidden();

        $this->subscription('pro');
        $this->actingAs($this->guardianUser)->get('/portal/asistencia')->assertOk();
        $this->actingAs($this->guardianUser)->get('/portal/estado-cuenta')->assertOk();
    }

    public function test_printable_report_and_portal_views_work_with_lazy_loading_guard_enabled(): void
    {
        $this->subscription('pro');
        Model::preventLazyLoading(true);
        $guardianEnrollment = $this->enrollmentForLevel('Inicial');

        $this->actingAs($this->guardianUser)->get('/dashboard')->assertOk()
            ->assertSee('MI PORTAL')->assertSee('Notas y libreta');
        $this->actingAs($this->guardianUser)->get('/portal/notas')->assertOk();
        $this->actingAs($this->guardianUser)->get('/portal/notas/'.$guardianEnrollment->id.'/libreta')->assertOk();
        $this->actingAs($this->guardianUser)->get('/portal/asistencia')->assertOk();
        $this->actingAs($this->guardianUser)->get('/portal/estado-cuenta')->assertOk();
    }

    public function test_staff_and_superadmin_without_a_portal_profile_get_a_clean_forbidden_response(): void
    {
        $this->subscription('pro');
        $this->actingAs($this->director)->get('/portal/notas')->assertForbidden();
        $this->actingAs($this->superAdmin)->withSession(['institucion_activa_id' => $this->institution->id])
            ->get('/portal/notas')->assertForbidden();
    }
}
