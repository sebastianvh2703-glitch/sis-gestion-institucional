<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Billing\BillingTransmissionResult;
use App\Contracts\Billing\ElectronicBillingGateway;
use App\Models\AuditoriaSistema;
use App\Models\ComprobanteElectronico;
use App\Models\ConceptoCobro;
use App\Models\CuentaPorCobrar;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\PagoRecibo;
use App\Models\Permission;
use App\Models\Sede;
use App\Models\User;
use App\Services\Treasury\TreasuryService;
use Illuminate\Testing\TestResponse;
use RuntimeException;

class SunatBillingTest extends DemoFeatureTestCase
{
    public function test_exempt_collection_is_transmitted_and_keeps_exact_tax_totals(): void
    {
        $this->actingAs($this->director);
        $enrollment = $this->enrollmentForLevel('Inicial');
        $account = $this->account($enrollment->id);
        $account->concepto->update(['tipo_afectacion_igv' => '20', 'afecto_mora' => false]);
        $this->setBalance($account, '50.00');
        $this->openCashbox();

        $payment = $this->collect($enrollment, [[$account, '50.00']])->assertCreated();
        $document = ComprobanteElectronico::query()->where('pago_id', $payment->json('data.id'))->firstOrFail();

        $this->assertSame('0.00', $document->op_gravada);
        $this->assertSame('50.00', $document->op_exonerada);
        $this->assertSame('0.00', $document->igv);
        $this->assertSame('50.00', $document->total);
        $this->assertSame('aceptado', $document->estado_sunat);
        $this->assertNotEmpty($document->hash_cpe);
        $this->assertSame('20', $document->payload_sunat_json['detalle'][0]['tipo_afectacion_igv']);
    }

    public function test_taxed_and_mixed_collection_splits_igv_in_integer_cents_per_line(): void
    {
        $this->actingAs($this->director);
        $enrollment = $this->enrollmentForLevel('Primaria');
        $exemptAccount = $this->account($enrollment->id);
        $exemptAccount->concepto->update(['tipo_afectacion_igv' => '20', 'afecto_mora' => false]);
        $this->setBalance($exemptAccount, '10.10');

        $taxedConcept = ConceptoCobro::query()->create([
            'institucion_id' => $this->institution->id,
            'codigo_interno' => 'SUNAT-TAXED-118',
            'nombre' => 'Venta gravada',
            'tipo' => 'materiales',
            'monto_base' => '118.00',
            'afecto_mora' => false,
            'mora_diaria' => '0.00',
            'tipo_afectacion_igv' => '10',
            'activo' => true,
        ]);
        $taxedAccount = CuentaPorCobrar::query()->create([
            'matricula_id' => $enrollment->id,
            'concepto_id' => $taxedConcept->id,
            'descripcion_cuota' => 'Venta gravada de prueba',
            'fecha_emision' => today()->toDateString(),
            'fecha_vencimiento' => today()->addDays(10)->toDateString(),
            'monto_original' => '118.00',
            'monto_total' => '118.00',
            'saldo_pendiente' => '118.00',
            'estado' => 'pendiente',
        ]);
        $taxedOnlyAccount = $this->newAccount($enrollment->id, $taxedConcept->id, 'Venta gravada individual', '118.00');

        $this->openCashbox();
        $taxOnlyPayment = $this->collect($enrollment, [[$taxedOnlyAccount, '118.00']])->assertCreated();
        $taxOnlyDocument = ComprobanteElectronico::query()
            ->where('pago_id', $taxOnlyPayment->json('data.id'))->firstOrFail();
        $this->assertSame('100.00', $taxOnlyDocument->op_gravada);
        $this->assertSame('0.00', $taxOnlyDocument->op_exonerada);
        $this->assertSame('18.00', $taxOnlyDocument->igv);
        $this->assertSame('118.00', $taxOnlyDocument->total);

        $payment = $this->collect($enrollment, [
            [$exemptAccount, '10.10'],
            [$taxedAccount, '118.00'],
        ])->assertCreated();
        $document = ComprobanteElectronico::query()->where('pago_id', $payment->json('data.id'))->firstOrFail();

        $this->assertSame('100.00', $document->op_gravada);
        $this->assertSame('10.10', $document->op_exonerada);
        $this->assertSame('18.00', $document->igv);
        $this->assertSame('128.10', $document->total);
        $this->assertSame(
            $this->cents($document->op_gravada) + $this->cents($document->op_exonerada) + $this->cents($document->igv),
            $this->cents($document->total),
        );
    }

    public function test_voucher_series_are_independent_per_site_and_start_at_one(): void
    {
        $this->actingAs($this->director);
        $enrollment = $this->enrollmentForLevel('Inicial');
        $account = $this->account($enrollment->id);
        $account->concepto->update(['afecto_mora' => false]);
        $this->openCashbox();
        $firstSitePreviousNumber = (int) (ComprobanteElectronico::query()->where('serie', 'B001')
            ->whereHas('pago', fn ($query) => $query->where('sede_id', $this->mainSite->id))
            ->max('correlativo') ?? 0);
        $firstPayment = $this->collect($enrollment, [[$account, '1.00']])->assertCreated();
        $firstDocument = ComprobanteElectronico::query()->where('pago_id', $firstPayment->json('data.id'))->firstOrFail();
        $this->putJson('/tesoreria/caja/cerrar', ['monto_fisico_declarado' => '100.00'])->assertOk();

        $secondSite = $this->institution->sedes()->create([
            'nombre' => 'Sede B para facturación',
            'codigo_local' => 'SUNAT-B',
            'es_principal' => false,
            'activo' => true,
            'serie_boleta' => 'B002',
        ]);
        $level = $enrollment->load('seccion.grado.nivel')->seccion->grado->nivel;
        $level->update(['sede_id' => $secondSite->id]);

        $service = app(TreasuryService::class);
        $service->openCashbox($this->institution, $secondSite, $this->schoolYear, $this->director, ['monto_inicial' => '0.00']);
        $remaining = $account->fresh()->saldo_pendiente;
        $secondPayment = $service->collectPayment(
            $this->institution,
            $secondSite,
            $this->schoolYear,
            $this->director,
            $this->paymentPayload($enrollment, [[$account, '1.00']]),
        );
        $secondDocument = $secondPayment->comprobante()->firstOrFail();

        $this->assertSame($firstSitePreviousNumber + 1, $firstDocument->correlativo);
        $this->assertSame('B001', $firstDocument->serie);
        $this->assertSame('B002-00000001', $secondDocument->serie.'-'.str_pad((string) $secondDocument->correlativo, 8, '0', STR_PAD_LEFT));
        $this->assertNotSame('0.00', $remaining);
    }

    public function test_gateway_failure_preserves_cash_payment_and_retry_audits_success(): void
    {
        $this->actingAs($this->director);
        $enrollment = $this->enrollmentForLevel('Inicial');
        $account = $this->account($enrollment->id);
        $account->concepto->update(['afecto_mora' => false]);
        $this->openCashbox();
        $attempt = 0;
        $gateway = \Mockery::mock(ElectronicBillingGateway::class);
        $gateway->shouldReceive('emitVoucher')->twice()->andReturnUsing(function () use (&$attempt): BillingTransmissionResult {
            if ($attempt++ === 0) {
                throw new RuntimeException('PSE no disponible');
            }

            return new BillingTransmissionResult('aceptado', 'hash-reintento', '0', 'Aceptado tras reintento.', []);
        });
        $this->app->instance(ElectronicBillingGateway::class, $gateway);

        $payment = $this->collect($enrollment, [[$account, '1.00']])->assertCreated();
        $paymentId = (int) $payment->json('data.id');
        $document = ComprobanteElectronico::query()->where('pago_id', $paymentId)->firstOrFail();
        $this->assertSame('pendiente_envio', $document->estado_sunat);
        $this->assertDatabaseHas('pagos_recibos', ['id' => $paymentId, 'estado' => 'procesado']);
        $this->assertDatabaseHas('comprobantes_electronicos', [
            'id' => $document->id,
            'sunat_mensaje_respuesta' => 'Error de transmisión: PSE no disponible',
        ]);

        $this->postJson("/tesoreria/movimientos/comprobantes/{$document->id}/reenviar-sunat")
            ->assertOk()->assertJsonPath('data.estado_sunat', 'aceptado');
        $this->assertDatabaseHas('auditoria_sistema', [
            'institucion_id' => $this->institution->id,
            'accion' => 'REENVIO_COMPROBANTE_SUNAT',
            'registro_id' => $document->id,
        ]);
    }

    public function test_voiding_an_issued_voucher_emits_linked_credit_note_and_printable_ticket(): void
    {
        $this->actingAs($this->director);
        $enrollment = $this->enrollmentForLevel('Inicial');
        $account = $this->account($enrollment->id);
        $account->concepto->update(['afecto_mora' => false]);
        $this->setBalance($account, '50.00');
        $this->openCashbox();
        $payment = $this->collect($enrollment, [[$account, '25.00']])->assertCreated();
        $paymentId = (int) $payment->json('data.id');
        $original = ComprobanteElectronico::query()->where('pago_id', $paymentId)->firstOrFail();

        $this->postJson("/tesoreria/caja/pagos/{$paymentId}/anular", [
            'motivo_anulacion' => 'Duplicidad de pago',
        ])->assertOk();

        $note = ComprobanteElectronico::query()->where('comprobante_referencia_id', $original->id)->firstOrFail();
        $this->assertSame('nota_credito', $note->tipo_comprobante);
        $this->assertSame('BC01', $note->serie);
        $this->assertSame('01', $note->motivo_nota_credito_codigo);
        $this->assertSame('Duplicidad de pago', $note->motivo_nota_credito_descripcion);
        $this->assertSame($original->total, $note->total);
        $this->assertSame($original->op_exonerada, $note->op_exonerada);
        $this->assertSame($original->op_gravada, $note->op_gravada);
        $this->assertSame($original->igv, $note->igv);
        $this->assertSame('aceptado', $note->estado_sunat);
        $paymentWithVouchers = $note->pago()->with(['comprobante', 'comprobantes'])->firstOrFail();
        $this->assertSame($original->id, $paymentWithVouchers->comprobante->id);
        $this->assertSame('boleta', $paymentWithVouchers->comprobante->tipo_comprobante);
        $this->assertDatabaseHas('auditoria_sistema', [
            'accion' => 'NOTA_CREDITO_EMITIDA',
            'registro_id' => $note->id,
        ]);
        $this->get("/tesoreria/movimientos/comprobantes/{$note->id}/ticket")
            ->assertOk()
            ->assertSee('Nota de crédito')
            ->assertSee('COMPROBANTE DE REFERENCIA')
            ->assertSee('Duplicidad de pago')
            ->assertSee('Op. Exonerada')
            ->assertSee('Op. Gravada')
            ->assertSee('IGV (18%)')
            ->assertSee('Hash CPE');

        $invoicePayload = $this->paymentPayload($enrollment, [[$account, '25.00']]);
        $invoicePayload['tipo_comprobante'] = 'factura';
        $invoicePayload['cliente_tipo_doc'] = 'RUC';
        $invoicePayload['cliente_num_doc'] = '20609988776';
        $invoice = $this->postJson('/tesoreria/caja/cobrar', $invoicePayload)->assertCreated();
        $invoicePaymentId = (int) $invoice->json('data.id');
        $invoiceOriginal = ComprobanteElectronico::query()->where('pago_id', $invoicePaymentId)->firstOrFail();
        $this->postJson("/tesoreria/caja/pagos/{$invoicePaymentId}/anular")->assertOk();
        $invoiceNote = ComprobanteElectronico::query()->with('referencia')
            ->where('comprobante_referencia_id', $invoiceOriginal->id)->firstOrFail();
        $this->assertSame('FC01', $invoiceNote->serie);
        $this->assertSame('factura', $invoiceNote->referencia->tipo_comprobante);
    }

    public function test_series_and_igv_controls_are_visible_editable_and_validated(): void
    {
        $this->actingAs($this->director);
        $this->get('/institucional/sedes')
            ->assertOk()
            ->assertSee('serie_boleta')
            ->assertSee('serie_factura')
            ->assertSee('serie_nota_credito_boleta')
            ->assertSee('serie_nota_credito_factura');
        $this->get('/tesoreria/conceptos')
            ->assertOk()
            ->assertSee('Exonerado · Catálogo 07 (20)')
            ->assertSee('Gravado · 18% · Catálogo 07 (10)');

        $this->postJson('/institucional/sedes', [
            'codigo_local' => 'SUNAT-BAD',
            'nombre' => 'Sede con serie inválida',
            'es_principal' => false,
            'activo' => true,
            'serie_boleta' => 'B01',
            'serie_factura' => 'F001',
            'serie_nota_credito_boleta' => 'BC01',
            'serie_nota_credito_factura' => 'FC01',
        ])->assertUnprocessable()->assertJsonValidationErrors('serie_boleta');

        $createdSite = $this->postJson('/institucional/sedes', [
            'codigo_local' => 'SUNAT-NEW',
            'nombre' => 'Sede SUNAT nueva',
            'es_principal' => false,
            'activo' => true,
            'serie_boleta' => 'B009',
            'serie_factura' => 'F009',
            'serie_nota_credito_boleta' => 'BC09',
            'serie_nota_credito_factura' => 'FC09',
        ])->assertCreated()->json('data');
        $siteId = (int) $createdSite['id'];
        $this->putJson("/institucional/sedes/{$siteId}", [
            'codigo_local' => 'SUNAT-NEW',
            'nombre' => 'Sede SUNAT actualizada',
            'es_principal' => false,
            'activo' => true,
            'serie_boleta' => 'B010',
            'serie_factura' => 'F010',
            'serie_nota_credito_boleta' => 'BC10',
            'serie_nota_credito_factura' => 'FC10',
        ])->assertOk()->assertJsonPath('data.serie_boleta', 'B010');

        $this->postJson('/tesoreria/conceptos', [
            'codigo_interno' => 'SUNAT-CONCEPT-10',
            'nombre' => 'Concepto gravado',
            'tipo' => 'materiales',
            'monto_base' => '118.00',
            'afecto_mora' => false,
            'mora_diaria' => '0.00',
            'tipo_afectacion_igv' => '10',
        ])->assertCreated();
        $concept = ConceptoCobro::query()->where('codigo_interno', 'SUNAT-CONCEPT-10')->firstOrFail();
        $this->putJson('/tesoreria/conceptos/'.$concept->id, [
            'codigo_interno' => 'SUNAT-CONCEPT-10',
            'nombre' => 'Concepto exonerado',
            'tipo' => 'materiales',
            'monto_base' => '118.00',
            'afecto_mora' => false,
            'mora_diaria' => '0.00',
            'tipo_afectacion_igv' => '20',
        ])->assertOk();
        $this->assertDatabaseHas('conceptos_cobro', [
            'id' => $concept->id,
            'tipo_afectacion_igv' => '20',
        ]);
    }

    public function test_resend_requires_manage_permission_and_foreign_tenant_ticket_is_hidden(): void
    {
        $this->actingAs($this->director);
        $enrollment = $this->enrollmentForLevel('Inicial');
        $account = $this->account($enrollment->id);
        $account->concepto->update(['afecto_mora' => false]);
        $this->openCashbox();
        $payment = $this->collect($enrollment, [[$account, '1.00']])->assertCreated();
        $document = ComprobanteElectronico::query()->where('pago_id', $payment->json('data.id'))->firstOrFail();

        $cashier = User::query()->where('email', 'tesoreria@innova-ebr.demo')->firstOrFail();
        $viewPermission = Permission::query()->where('name', 'administrativa.tesoreria.ver')->firstOrFail();
        $this->putJson('/institucional/roles/'.$this->role('administrativo_tesoreria')->id.'/permisos', [
            'permission_ids' => [$viewPermission->id],
        ])->assertOk();
        $this->actingAs($cashier)->postJson("/tesoreria/movimientos/comprobantes/{$document->id}/reenviar-sunat")
            ->assertForbidden();

        $this->actingAs($this->superAdmin)->postJson('/saas/instituciones', $this->onboardingPayload('tenant-check'))
            ->assertCreated();
        $foreignInstitution = Institucion::query()->where('ruc', '20609988000')->firstOrFail();
        $foreignSite = $foreignInstitution->sedes()->firstOrFail();
        $foreignAdmin = User::query()->where('institucion_id', $foreignInstitution->id)->firstOrFail();
        $foreignPayment = PagoRecibo::query()->create([
            'sede_id' => $foreignSite->id,
            'numero_operacion_interna' => 'TENANT-FOREIGN-01',
            'fecha_pago' => now(),
            'metodo_pago' => 'efectivo',
            'monto_pagado' => '1.00',
            'estado' => 'procesado',
            'usuario_registro_id' => $foreignAdmin->id,
        ]);
        $foreignDocument = ComprobanteElectronico::query()->create([
            'pago_id' => $foreignPayment->id,
            'tipo_comprobante' => 'boleta',
            'serie' => 'B001',
            'correlativo' => 1,
            'cliente_tipo_doc' => 'DNI',
            'cliente_num_doc' => '12345678',
            'cliente_nombre_razon' => 'Cliente externo',
            'subtotal' => '1.00',
            'op_exonerada' => '1.00',
            'total' => '1.00',
            'estado_sunat' => 'aceptado',
        ]);

        $this->actingAs($this->director)
            ->get("/tesoreria/movimientos/comprobantes/{$foreignDocument->id}/ticket")
            ->assertNotFound();
    }

    private function openCashbox(): void
    {
        $this->postJson('/tesoreria/caja/abrir', ['monto_inicial' => '100.00'])->assertCreated();
    }

    private function account(int $enrollmentId): CuentaPorCobrar
    {
        return CuentaPorCobrar::query()->where('matricula_id', $enrollmentId)
            ->where('saldo_pendiente', '>', 0)->with('concepto')->orderBy('id')->firstOrFail();
    }

    private function setBalance(CuentaPorCobrar $account, string $amount): void
    {
        $account->update([
            'monto_original' => $amount,
            'monto_total' => $amount,
            'saldo_pendiente' => $amount,
            'estado' => 'pendiente',
        ]);
    }

    private function newAccount(int $enrollmentId, int $conceptId, string $description, string $amount): CuentaPorCobrar
    {
        return CuentaPorCobrar::query()->create([
            'matricula_id' => $enrollmentId,
            'concepto_id' => $conceptId,
            'descripcion_cuota' => $description,
            'fecha_emision' => today()->toDateString(),
            'fecha_vencimiento' => today()->addDays(10)->toDateString(),
            'monto_original' => $amount,
            'monto_total' => $amount,
            'saldo_pendiente' => $amount,
            'estado' => 'pendiente',
        ]);
    }

    /** @param array<int, array{0:CuentaPorCobrar,1:string}> $items */
    private function collect(Matricula $enrollment, array $items): TestResponse
    {
        return $this->postJson('/tesoreria/caja/cobrar', $this->paymentPayload($enrollment, $items));
    }

    /** @param array<int, array{0:CuentaPorCobrar,1:string}> $items
     * @return array<string, mixed>
     */
    private function paymentPayload(Matricula $enrollment, array $items): array
    {
        return [
            'matricula_id' => $enrollment->id,
            'metodo_pago' => 'efectivo',
            'tipo_comprobante' => 'boleta',
            'cliente_tipo_doc' => 'DNI',
            'cliente_num_doc' => $enrollment->estudiante->numero_documento,
            'cliente_nombre_razon' => $enrollment->estudiante->nombres.' '.$enrollment->estudiante->apellido_paterno,
            'detalles' => array_map(fn (array $item): array => [
                'cuenta_por_cobrar_id' => $item[0]->id,
                'monto_aplicado' => $item[1],
            ], $items),
        ];
    }

    private function cents(string $amount): int
    {
        [$whole, $fraction] = explode('.', $amount);

        return ((int) $whole * 100) + (int) $fraction;
    }
}
