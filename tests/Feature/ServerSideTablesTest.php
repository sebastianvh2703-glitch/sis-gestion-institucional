<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AnioEscolar;
use App\Models\AuditoriaSistema;
use App\Models\ComprobanteElectronico;
use App\Models\ConceptoCobro;
use App\Models\CuentaPorCobrar;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\NivelEducativo;
use App\Models\PagoDetalle;
use App\Models\PagoRecibo;
use App\Models\ProveedorEgreso;
use App\Models\Seccion;
use App\Models\Sede;
use App\Models\User;

class ServerSideTablesTest extends DemoFeatureTestCase
{
    public function test_students_are_server_paginated_filtered_sorted_and_authorized(): void
    {
        $this->actingAs($this->director);
        $this->makeStudents(110);
        $studentCount = Estudiante::query()->forInstitution((int) $this->institution->id)->count();

        $this->get('/administracion/estudiantes')->assertOk()->assertDontSee('SL3-ST-109');
        $this->dataTable('/administracion/estudiantes/datos', ['draw' => 8, 'start' => 100, 'length' => 10])
            ->assertOk()
            ->assertJsonPath('draw', 8)
            ->assertJsonPath('recordsTotal', $studentCount)
            ->assertJsonPath('recordsFiltered', $studentCount)
            ->assertJsonCount(10, 'data');
        $this->dataTable('/administracion/estudiantes/datos', ['draw' => 9, 'length' => 500])
            ->assertOk()->assertJsonCount(100, 'data');
        $this->dataTable('/administracion/estudiantes/datos', ['length' => 5])
            ->assertOk()->assertJsonCount(5, 'data');

        $ordered = $this->dataTable('/administracion/estudiantes/datos', [
            'search' => ['value' => '_Ordenado'],
            'order' => [['column' => 0, 'dir' => 'asc']],
        ])->assertOk()->assertJsonPath('recordsFiltered', 2);
        $this->assertStringContainsString('Alfa_Ordenado', $ordered->json('data.0.nombres'));
        $this->dataTable('/administracion/estudiantes/datos', [
            'estado' => 'retirado', 'search' => ['value' => 'SL3-ST-000'],
        ])->assertOk()->assertJsonPath('recordsFiltered', 1);
        $this->dataTable('/administracion/estudiantes/datos', [
            'order' => [['column' => 99, 'dir' => 'desc']],
        ])->assertUnprocessable();

        $this->actingAs($this->teacher);
        $this->getJson('/administracion/estudiantes/datos')->assertForbidden();
    }

    public function test_enrollments_are_scoped_to_active_site_and_year_with_server_filters(): void
    {
        $this->actingAs($this->director);
        $current = $this->enrollmentForLevel('Inicial');
        $current->seccion->update(['aforo_maximo' => 500]);

        for ($i = 0; $i < 110; $i++) {
            $student = $this->makeStudent(
                78020000 + $i,
                'SL3-EN-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                $i === 0 ? 'Zulu_Ordenado' : ($i === 1 ? 'Alfa_Ordenado' : 'Matrícula Volumen '.$i),
            );
            $this->makeEnrollment($student, $current->seccion, $this->schoolYear, 'SL3-MAT-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT));
        }

        $otherSite = Sede::query()->create([
            'institucion_id' => $this->institution->id, 'codigo_local' => 'SL3-2',
            'nombre' => 'Sede secundaria', 'es_principal' => false, 'activo' => true,
        ]);
        $otherLevel = NivelEducativo::query()->create([
            'sede_id' => $otherSite->id, 'codigo_modular' => '90009992', 'nombre' => 'Inicial',
            'tipo_calificacion' => 'literal', 'activo' => true,
        ]);
        $otherGrade = Grado::query()->create([
            'nivel_id' => $otherLevel->id, 'codigo_siagie' => 'SL3-INI-3', 'nombre' => '3 Años',
            'orden' => 1, 'edad_normativa' => 3,
        ]);
        $otherSection = Seccion::query()->create([
            'anio_escolar_id' => $this->schoolYear->id, 'grado_id' => $otherGrade->id,
            'nombre' => 'Sede secundaria', 'aforo_maximo' => 20, 'turno' => 'manana', 'activo' => true,
        ]);
        $otherSiteStudent = $this->makeStudent(78020888, 'SL3-EN-OTRA-SEDE', 'Sede secundaria');
        $this->makeEnrollment($otherSiteStudent, $otherSection, $this->schoolYear, 'SL3-MAT-OTRA-SEDE');

        $nextYear = AnioEscolar::query()->create([
            'institucion_id' => $this->institution->id, 'anio' => 2027, 'nombre' => 'Año 2027',
            'fecha_inicio' => '2027-01-01', 'fecha_fin' => '2027-12-31', 'estado' => 'planificacion',
        ]);
        $nextSection = Seccion::query()->create([
            'anio_escolar_id' => $nextYear->id, 'grado_id' => $current->seccion->grado_id,
            'nombre' => 'Otro año', 'aforo_maximo' => 20, 'turno' => 'manana', 'activo' => true,
        ]);
        $nextYearStudent = $this->makeStudent(78020999, 'SL3-EN-2027', 'Solo año 2027');
        $this->makeEnrollment($nextYearStudent, $nextSection, $nextYear, 'SL3-MAT-2027');

        $expected = Matricula::query()->forInstitution((int) $this->institution->id)
            ->forSede((int) $this->mainSite->id)->forAnioEscolar((int) $this->schoolYear->id)->count();
        $this->get('/administracion/matriculas')->assertOk()->assertDontSee('SL3-MAT-109');
        $this->dataTable('/administracion/matriculas/datos', ['draw' => 2, 'start' => 100, 'length' => 10])
            ->assertOk()->assertJsonPath('draw', 2)->assertJsonPath('recordsTotal', $expected)
            ->assertJsonPath('recordsFiltered', $expected)->assertJsonCount(10, 'data');
        $this->dataTable('/administracion/matriculas/datos', ['length' => 500])
            ->assertOk()->assertJsonCount(100, 'data');

        $this->dataTable('/administracion/matriculas/datos', [
            'nivel' => $current->seccion->grado->nivel->nombre,
            'grado' => $current->seccion->grado_id,
            'seccion' => $current->seccion_id,
            'estado' => 'matriculado',
            'search' => ['value' => '_Ordenado'],
            'order' => [['column' => 0, 'dir' => 'asc']],
        ])->assertOk()->assertJsonPath('recordsFiltered', 2);
        $this->dataTable('/administracion/matriculas/datos', [
            'seccion' => $nextSection->id,
        ])->assertOk()->assertJsonPath('recordsFiltered', 0);
        $this->dataTable('/administracion/matriculas/datos', [
            'order' => [['column' => 99, 'dir' => 'asc']],
        ])->assertUnprocessable();

        $this->getJson('/administracion/matriculas/estudiantes-disponibles?q=SL3-EN-2027')
            ->assertOk()->assertJsonPath('data.items.0.id', $nextYearStudent->id);
        $this->actingAs($this->teacher);
        $this->getJson('/administracion/matriculas/datos')->assertForbidden();
    }

    public function test_treasury_receipts_and_expenses_are_paged_filtered_and_year_scoped(): void
    {
        $this->subscription('pro');
        $this->actingAs($this->director);
        $account = CuentaPorCobrar::query()->whereHas('matricula', fn ($query) => $query->where('anio_escolar_id', $this->schoolYear->id))->firstOrFail();
        $receiptBaseline = ComprobanteElectronico::query()->whereHas('pago.detalles.cuenta', fn ($query) => $query->whereHas(
            'matricula', fn ($matriculas) => $matriculas->where('anio_escolar_id', $this->schoolYear->id),
        ))->count();
        $expenseBaseline = ProveedorEgreso::query()->forInstitution((int) $this->institution->id)->forSede((int) $this->mainSite->id)
            ->whereBetween('fecha_egreso', [$this->schoolYear->fecha_inicio, $this->schoolYear->fecha_fin])->count();
        $nextYear = AnioEscolar::query()->create([
            'institucion_id' => $this->institution->id, 'anio' => 2027, 'nombre' => 'Año 2027',
            'fecha_inicio' => '2027-01-01', 'fecha_fin' => '2027-12-31', 'estado' => 'planificacion',
        ]);
        $currentSection = Seccion::query()->where('anio_escolar_id', $this->schoolYear->id)->firstOrFail();
        $nextSection = Seccion::query()->create([
            'anio_escolar_id' => $nextYear->id, 'grado_id' => $currentSection->grado_id,
            'nombre' => 'Siguiente año', 'aforo_maximo' => 20, 'turno' => 'manana', 'activo' => true,
        ]);
        $nextYearStudent = $this->makeStudent(78020997, 'SL3-TES-2027', 'Solo tesoreria 2027');
        $nextYearEnrollment = $this->makeEnrollment(
            $nextYearStudent, $nextSection, $nextYear, 'SL3-MAT-TES-2027',
        );
        $nextYearAccount = CuentaPorCobrar::query()->create([
            'matricula_id' => $nextYearEnrollment->id, 'concepto_id' => $account->concepto_id,
            'descripcion_cuota' => 'Cuota siguiente año', 'fecha_emision' => '2027-01-01',
            'fecha_vencimiento' => '2027-01-31', 'monto_original' => '10.00',
            'descuento_beca' => '0.00', 'mora_acumulada' => '0.00', 'monto_total' => '10.00',
            'saldo_pendiente' => '10.00', 'estado' => 'pendiente',
        ]);
        $nextYearPayment = PagoRecibo::query()->create([
            'sede_id' => $this->mainSite->id, 'apoderado_pagador_id' => $this->guardian->id,
            'numero_operacion_interna' => 'SL3-PAGO-OTRO-ANIO', 'fecha_pago' => '2027-01-10 12:00:00',
            'metodo_pago' => 'efectivo', 'monto_pagado' => '10.00',
            'estado' => 'procesado', 'usuario_registro_id' => $this->director->id,
        ]);
        PagoDetalle::query()->create([
            'pago_id' => $nextYearPayment->id, 'cuenta_por_cobrar_id' => $nextYearAccount->id,
            'monto_aplicado' => '10.00',
        ]);
        ComprobanteElectronico::query()->create([
            'pago_id' => $nextYearPayment->id, 'tipo_comprobante' => 'boleta', 'serie' => 'S003',
            'correlativo' => 19998, 'cliente_tipo_doc' => 'DNI', 'cliente_num_doc' => '78040000',
            'cliente_nombre_razon' => 'Recibo de otro ano', 'subtotal' => '10.00', 'igv' => '0.00',
            'total' => '10.00', 'estado_sunat' => 'pendiente_envio',
        ]);
        $otherSite = Sede::query()->create([
            'institucion_id' => $this->institution->id, 'codigo_local' => 'SL3-3',
            'nombre' => 'Sede secundaria', 'es_principal' => false, 'activo' => true,
        ]);
        $otherSitePayment = PagoRecibo::query()->create([
            'sede_id' => $otherSite->id, 'apoderado_pagador_id' => $this->guardian->id,
            'numero_operacion_interna' => 'SL3-PAGO-OTRA-SEDE', 'fecha_pago' => '2026-12-10 12:00:00',
            'metodo_pago' => 'efectivo', 'monto_pagado' => '10.00',
            'estado' => 'procesado', 'usuario_registro_id' => $this->director->id,
        ]);
        PagoDetalle::query()->create([
            'pago_id' => $otherSitePayment->id, 'cuenta_por_cobrar_id' => $account->id, 'monto_aplicado' => '10.00',
        ]);
        ComprobanteElectronico::query()->create([
            'pago_id' => $otherSitePayment->id, 'tipo_comprobante' => 'boleta', 'serie' => 'S003',
            'correlativo' => 19999, 'cliente_tipo_doc' => 'DNI', 'cliente_num_doc' => '78040000',
            'cliente_nombre_razon' => 'Recibo de otra sede', 'subtotal' => '10.00', 'igv' => '0.00',
            'total' => '10.00', 'estado_sunat' => 'pendiente_envio',
        ]);
        ProveedorEgreso::query()->create([
            'sede_id' => $otherSite->id, 'razon_social_proveedor' => 'Proveedor otra sede',
            'concepto_egreso' => 'Gasto sede secundaria', 'tipo_documento_sustento' => 'factura',
            'numero_documento' => 'SL3-EG-OTRA-SEDE', 'monto' => '10.00',
            'fecha_egreso' => '2026-12-10', 'usuario_registro_id' => $this->director->id,
        ]);
        ProveedorEgreso::query()->create([
            'sede_id' => $this->mainSite->id, 'razon_social_proveedor' => 'Proveedor otro año',
            'concepto_egreso' => 'Gasto año siguiente', 'tipo_documento_sustento' => 'factura',
            'numero_documento' => 'SL3-EG-OTRO-ANIO', 'monto' => '10.00',
            'fecha_egreso' => '2027-01-02', 'usuario_registro_id' => $this->director->id,
        ]);
        $this->makeMovements($account, 110);

        $this->get('/tesoreria/movimientos')->assertOk()->assertDontSee('SL3-EG-109');
        $this->dataTable('/tesoreria/movimientos/datos/comprobantes', ['draw' => 3, 'start' => 100, 'length' => 10])
            ->assertOk()->assertJsonPath('draw', 3)->assertJsonPath('recordsTotal', $receiptBaseline + 110)
            ->assertJsonPath('recordsFiltered', $receiptBaseline + 110)->assertJsonCount(10, 'data');
        $this->dataTable('/tesoreria/movimientos/datos/comprobantes', ['length' => 500])
            ->assertOk()->assertJsonCount(100, 'data');
        $sortedReceipts = $this->dataTable('/tesoreria/movimientos/datos/comprobantes', [
            'search' => ['value' => 'S3_ORDERED_'],
            'order' => [['column' => 3, 'dir' => 'desc']],
        ])->assertOk()->assertJsonPath('recordsFiltered', 2);
        $this->assertSame('9.00', $sortedReceipts->json('data.0.total'));
        $this->dataTable('/tesoreria/movimientos/datos/comprobantes', [
            'desde' => '2026-12-10', 'hasta' => '2026-12-10', 'estado_sunat' => 'aceptado',
            'search' => ['value' => 'SL3-PAGO-009'],
        ])->assertOk()->assertJsonPath('recordsFiltered', 1);
        $this->dataTable('/tesoreria/movimientos/datos/comprobantes', [
            'order' => [['column' => 99, 'dir' => 'desc']],
        ])->assertUnprocessable();

        $this->dataTable('/tesoreria/movimientos/datos/egresos', ['draw' => 4, 'start' => 100, 'length' => 10])
            ->assertOk()->assertJsonPath('draw', 4)->assertJsonPath('recordsTotal', $expenseBaseline + 110)
            ->assertJsonPath('recordsFiltered', $expenseBaseline + 110)->assertJsonCount(10, 'data');
        $this->dataTable('/tesoreria/movimientos/datos/egresos', ['length' => 500])
            ->assertOk()->assertJsonCount(100, 'data');
        $this->dataTable('/tesoreria/movimientos/datos/egresos', ['length' => 5])
            ->assertOk()->assertJsonCount(5, 'data');
        $sortedExpenses = $this->dataTable('/tesoreria/movimientos/datos/egresos', [
            'search' => ['value' => 'S3_ORDERED_'],
            'order' => [['column' => 5, 'dir' => 'desc']],
        ])->assertOk()->assertJsonPath('recordsFiltered', 2);
        $this->assertSame('9.00', $sortedExpenses->json('data.0.monto'));
        $this->dataTable('/tesoreria/movimientos/datos/egresos', [
            'desde' => '2026-12-10', 'hasta' => '2026-12-10',
            'search' => ['value' => 'SL3-EG-009'],
        ])->assertOk()->assertJsonPath('recordsFiltered', 1);
        $this->dataTable('/tesoreria/movimientos/datos/egresos', [
            'order' => [['column' => 99, 'dir' => 'desc']],
        ])->assertUnprocessable();

        $this->actingAs($this->teacher);
        $this->getJson('/tesoreria/movimientos/datos/comprobantes')->assertForbidden();
        $this->getJson('/tesoreria/movimientos/datos/egresos')->assertForbidden();
    }

    public function test_audit_data_table_filters_dates_actions_paginates_and_checks_rbac(): void
    {
        $this->actingAs($this->director);
        for ($i = 0; $i < 110; $i++) {
            AuditoriaSistema::query()->create([
                'institucion_id' => $this->institution->id, 'user_id' => $this->director->id,
                'accion' => $i < 2 ? 'S3_AUDIT_ORDEN' : 'S3_AUDIT_BULK',
                'tabla_afectada' => 'server_side_test', 'registro_id' => $i + 1,
                'created_at' => $i === 0 ? '2026-12-10 12:00:00' : '2026-12-11 12:00:00',
            ]);
        }

        $total = AuditoriaSistema::query()->where('institucion_id', $this->institution->id)->count();
        $this->get('/institucional/auditoria')->assertOk()->assertDontSee('S3_AUDIT_BULK');
        $this->dataTable('/institucional/auditoria/datos', ['draw' => 5, 'start' => 100, 'length' => 10])
            ->assertOk()->assertJsonPath('draw', 5)->assertJsonPath('recordsTotal', $total)
            ->assertJsonPath('recordsFiltered', $total)->assertJsonCount(10, 'data');
        $this->dataTable('/institucional/auditoria/datos', ['length' => 500])
            ->assertOk()->assertJsonCount(100, 'data');
        $ordered = $this->dataTable('/institucional/auditoria/datos', [
            'search' => ['value' => 'S3_AUDIT_ORDEN'],
            'order' => [['column' => 1, 'dir' => 'asc']],
        ])->assertOk()->assertJsonPath('recordsFiltered', 2);
        $this->assertSame('S3_AUDIT_ORDEN', $ordered->json('data.0.accion'));
        $this->dataTable('/institucional/auditoria/datos', [
            'accion' => 'S3_AUDIT', 'fecha_desde' => '2026-12-10', 'fecha_hasta' => '2026-12-10',
        ])->assertOk()->assertJsonPath('recordsFiltered', 1);
        $this->dataTable('/institucional/auditoria/datos', [
            'order' => [['column' => 99, 'dir' => 'desc']],
        ])->assertUnprocessable();

        $this->actingAs($this->teacher);
        $this->getJson('/institucional/auditoria/datos')->assertForbidden();
    }

    public function test_server_side_endpoints_never_return_another_tenants_records(): void
    {
        $this->subscription('pro');
        $this->actingAs($this->superAdmin)->postJson('/saas/instituciones', $this->onboardingPayload())->assertCreated();
        $institution = Institucion::query()->where('ruc', '20609988777')->firstOrFail();
        $site = $institution->sedes()->firstOrFail();
        $year = AnioEscolar::query()->where('institucion_id', $institution->id)->firstOrFail();
        $director = User::query()->where('email', 'directora+b@colegio.demo')->firstOrFail();
        $level = NivelEducativo::query()->create([
            'sede_id' => $site->id, 'codigo_modular' => '90009991', 'nombre' => 'Inicial',
            'tipo_calificacion' => 'literal', 'activo' => true,
        ]);
        $grade = Grado::query()->create([
            'nivel_id' => $level->id, 'codigo_siagie' => 'B-INI-3', 'nombre' => '3 Años', 'orden' => 1, 'edad_normativa' => 3,
        ]);
        $section = Seccion::query()->create([
            'anio_escolar_id' => $year->id, 'grado_id' => $grade->id, 'nombre' => 'QA',
            'aforo_maximo' => 18, 'turno' => 'manana', 'activo' => true,
        ]);
        $student = $this->makeStudent(78030001, 'SL3-TENANT-B', 'Registro tenant privado', $institution);
        $this->makeEnrollment($student, $section, $year, 'SL3-TENANT-MAT-B', $director);
        $concept = ConceptoCobro::query()->create([
            'institucion_id' => $institution->id, 'codigo_interno' => 'SL3-B', 'nombre' => 'Concepto tenant B',
            'tipo' => 'pension', 'monto_base' => '10.00', 'afecto_mora' => false, 'mora_diaria' => '0.00', 'activo' => true,
        ]);
        $account = CuentaPorCobrar::query()->create([
            'matricula_id' => Matricula::query()->where('estudiante_id', $student->id)->value('id'),
            'concepto_id' => $concept->id, 'descripcion_cuota' => 'Cuota tenant B',
            'fecha_emision' => '2027-01-01', 'fecha_vencimiento' => '2027-01-31',
            'monto_original' => '10.00', 'descuento_beca' => '0.00', 'mora_acumulada' => '0.00',
            'monto_total' => '10.00', 'saldo_pendiente' => '10.00', 'estado' => 'pendiente',
        ]);
        $payment = PagoRecibo::query()->create([
            'sede_id' => $site->id, 'numero_operacion_interna' => 'SL3-TENANT-B',
            'fecha_pago' => '2027-01-02 10:00:00', 'metodo_pago' => 'efectivo', 'monto_pagado' => '10.00',
            'estado' => 'procesado', 'usuario_registro_id' => $director->id,
        ]);
        PagoDetalle::query()->create(['pago_id' => $payment->id, 'cuenta_por_cobrar_id' => $account->id, 'monto_aplicado' => '10.00']);
        ComprobanteElectronico::query()->create([
            'pago_id' => $payment->id, 'tipo_comprobante' => 'boleta', 'serie' => 'B009', 'correlativo' => 9001,
            'cliente_tipo_doc' => 'DNI', 'cliente_num_doc' => '78030001', 'cliente_nombre_razon' => 'RECIBO TENANT B',
            'subtotal' => '10.00', 'igv' => '0.00', 'total' => '10.00', 'estado_sunat' => 'pendiente_envio',
        ]);
        ProveedorEgreso::query()->create([
            'sede_id' => $site->id, 'razon_social_proveedor' => 'EGRESO TENANT B',
            'concepto_egreso' => 'Compra privada', 'tipo_documento_sustento' => 'factura',
            'numero_documento' => 'SL3-B-001', 'monto' => '10.00', 'fecha_egreso' => '2027-01-02',
            'usuario_registro_id' => $director->id,
        ]);
        AuditoriaSistema::query()->create([
            'institucion_id' => $institution->id, 'user_id' => $director->id, 'accion' => 'AUDIT TENANT B',
            'tabla_afectada' => 'privada', 'registro_id' => 1,
        ]);

        $this->actingAs($this->director);
        $this->getJson('/administracion/estudiantes/datos')->assertOk()->assertDontSee('SL3-TENANT-B');
        $this->getJson('/administracion/matriculas/datos')->assertOk()->assertDontSee('SL3-TENANT-MAT-B');
        $this->getJson('/tesoreria/movimientos/datos/comprobantes')->assertOk()->assertDontSee('RECIBO TENANT B');
        $this->getJson('/tesoreria/movimientos/datos/egresos')->assertOk()->assertDontSee('EGRESO TENANT B');
        $this->getJson('/institucional/auditoria/datos')->assertOk()->assertDontSee('AUDIT TENANT B');
    }

    private function dataTable(string $path, array $parameters = []): \Illuminate\Testing\TestResponse
    {
        $query = http_build_query($parameters);
        return $this->getJson($path.($query === '' ? '' : '?'.$query));
    }

    private function makeStudents(int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->makeStudent(
                78010000 + $i,
                'SL3-ST-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                $i === 0 ? 'Zulu_Ordenado' : ($i === 1 ? 'Alfa_Ordenado' : 'Volumen '.$i),
                null,
                $i === 0 ? 'retirado' : 'activo',
            );
        }
    }

    private function makeStudent(
        int $document,
        string $code,
        string $lastName,
        ?Institucion $institution = null,
        string $status = 'activo',
    ): Estudiante {
        return Estudiante::query()->create([
            'institucion_id' => ($institution ?? $this->institution)->id,
            'codigo_estudiante_siagie' => $code,
            'tipo_documento' => 'DNI', 'numero_documento' => (string) $document,
            'nombres' => 'Registro', 'apellido_paterno' => $lastName, 'apellido_materno' => 'Slice',
            'fecha_nacimiento' => '2019-01-01', 'sexo' => 'F', 'estado_general' => $status,
        ]);
    }

    private function makeEnrollment(
        Estudiante $student,
        Seccion $section,
        AnioEscolar $year,
        string $code,
        ?User $registrar = null,
    ): Matricula {
        return Matricula::query()->create([
            'codigo_matricula' => $code, 'anio_escolar_id' => $year->id, 'estudiante_id' => $student->id,
            'seccion_id' => $section->id, 'fecha_matricula' => '2026-12-10', 'tipo_matricula' => 'regular',
            'condicion' => 'ingreso_nuevo', 'estado' => 'matriculado',
            'usuario_registro_id' => ($registrar ?? $this->director)->id,
        ]);
    }

    private function makeMovements(CuentaPorCobrar $account, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $operation = 'SL3-PAGO-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $date = '2026-12-'.str_pad((string) (1 + ($i % 15)), 2, '0', STR_PAD_LEFT);
            $amount = $i === 0 ? '9.00' : ($i === 1 ? '2.00' : number_format($i + 1, 2, '.', ''));
            $payment = PagoRecibo::query()->create([
                'sede_id' => $this->mainSite->id, 'apoderado_pagador_id' => $this->guardian->id,
                'numero_operacion_interna' => $operation, 'fecha_pago' => $date.' 12:00:00',
                'metodo_pago' => 'efectivo', 'monto_pagado' => $amount,
                'estado' => 'procesado', 'usuario_registro_id' => $this->director->id,
            ]);
            PagoDetalle::query()->create([
                'pago_id' => $payment->id, 'cuenta_por_cobrar_id' => $account->id, 'monto_aplicado' => $amount,
            ]);
            $document = ComprobanteElectronico::query()->create([
                'pago_id' => $payment->id, 'tipo_comprobante' => 'boleta', 'serie' => 'S003', 'correlativo' => 10000 + $i,
                'cliente_tipo_doc' => 'DNI', 'cliente_num_doc' => '78040000',
                'cliente_nombre_razon' => $i < 2 ? 'S3_ORDERED_'.$i : 'Pagador volumen '.$i,
                'subtotal' => $amount, 'igv' => '0.00', 'total' => $amount,
                'estado_sunat' => $i === 9 ? 'aceptado' : 'pendiente_envio',
            ]);
            $document->forceFill(['created_at' => $date.' 12:00:00'])->save();
            ProveedorEgreso::query()->create([
                'sede_id' => $this->mainSite->id, 'razon_social_proveedor' => 'Proveedor '.$i,
                'concepto_egreso' => $i < 2 ? 'S3_ORDERED_'.$i : 'Gasto volumen '.$i,
                'tipo_documento_sustento' => 'factura', 'numero_documento' => 'SL3-EG-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'monto' => $amount, 'fecha_egreso' => $date, 'usuario_registro_id' => $this->director->id,
            ]);
        }
    }
}
