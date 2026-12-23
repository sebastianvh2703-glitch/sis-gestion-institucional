<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ConceptoCobro;
use App\Models\CuentaPorCobrar;
use App\Models\PagoRecibo;
use App\Models\AuditoriaSistema;
use App\Models\CajaChica;
use App\Models\NotificacionUsuario;
use App\Models\Permission;
use App\Models\User;
use App\Services\Treasury\TreasuryService;
use App\Exceptions\InstitutionalRuleViolation;

class TreasuryWorkflowTest extends DemoFeatureTestCase
{
    public function test_expense_action_explains_closed_cashbox_and_enables_after_opening(): void
    {
        $this->actingAs($this->director);

        $this->get('/tesoreria/movimientos')->assertOk()
            ->assertSee('data-open-expense disabled', false)
            ->assertSee('Abre una caja en Caja y cobranza para habilitar el registro de egresos.');

        $this->postJson('/tesoreria/caja/abrir', ['monto_inicial' => '100.00'])->assertCreated();

        $this->get('/tesoreria/movimientos')->assertOk()
            ->assertDontSee('data-open-expense disabled', false)
            ->assertDontSee('expense-cashbox-note');
    }

    public function test_bulk_fee_generation_is_idempotent(): void
    {
        $this->actingAs($this->director);
        $enrollment = $this->enrollmentForLevel('Primaria');
        $concept = ConceptoCobro::query()->where('institucion_id', $this->institution->id)->where('codigo_interno', 'PEN-MAR-2026')->firstOrFail();
        $payload = [
            'concepto_id' => $concept->id, 'seccion_id' => $enrollment->seccion_id,
            'descripcion_cuota' => 'Cuota QA única 2026', 'fecha_emision' => '2026-12-16', 'fecha_vencimiento' => '2026-12-31',
        ];

        $this->postJson('/tesoreria/conceptos/cuotas', $payload)->assertCreated()->assertJsonPath('data.emitidas', 1);
        $this->postJson('/tesoreria/conceptos/cuotas', $payload)->assertCreated()->assertJsonPath('data.emitidas', 0);
        $this->assertSame(1, CuentaPorCobrar::query()->where('matricula_id', $enrollment->id)->where('descripcion_cuota', 'Cuota QA única 2026')->count());
    }

    public function test_partial_collection_emits_exempt_receipt_and_void_restores_balance_and_audits(): void
    {
        $this->actingAs($this->director);
        $enrollment = $this->enrollmentForLevel('Inicial');
        $account = CuentaPorCobrar::query()->where('matricula_id', $enrollment->id)->where('saldo_pendiente', '>', 0)->firstOrFail();
        $initialBalance = (float) $account->saldo_pendiente;
        $amount = number_format($initialBalance / 2, 2, '.', '');
        $this->postJson('/tesoreria/caja/abrir', ['monto_inicial' => '100.00'])->assertCreated();

        $paymentResponse = $this->postJson('/tesoreria/caja/cobrar', [
            'matricula_id' => $enrollment->id, 'metodo_pago' => 'efectivo', 'tipo_comprobante' => 'boleta',
            'cliente_tipo_doc' => 'DNI', 'cliente_num_doc' => $enrollment->estudiante->numero_documento,
            'cliente_nombre_razon' => $enrollment->estudiante->nombres.' '.$enrollment->estudiante->apellido_paterno,
            'detalles' => [['cuenta_por_cobrar_id' => $account->id, 'monto_aplicado' => $amount]],
        ])->assertCreated();
        $paymentId = (int) $paymentResponse->json('data.id');
        $this->assertDatabaseHas('cuentas_por_cobrar', ['id' => $account->id, 'saldo_pendiente' => number_format($initialBalance - (float) $amount, 2, '.', '')]);
        $this->assertDatabaseHas('comprobantes_electronicos', [
            'pago_id' => $paymentId, 'igv' => '0.00', 'estado_sunat' => 'aceptado',
        ]);

        $this->assertDatabaseHas('notificaciones_usuario', [
            'user_id' => $this->guardianUser->id, 'tipo' => 'pago_confirmado', 'url_accion' => '/portal/estado-cuenta',
        ]);
        $this->putJson('/tesoreria/caja/cerrar', ['monto_fisico_declarado' => '100.00'])->assertOk();
        $closedCashbox = CajaChica::query()->where('usuario_cajero_id', $this->director->id)->where('estado', 'cerrada')->latest('id')->firstOrFail();
        $historicalClose = $closedCashbox->monto_sistema_cierre;

        $this->postJson("/tesoreria/caja/pagos/{$paymentId}/anular")->assertOk();
        $this->assertSame($historicalClose, $closedCashbox->fresh()->monto_sistema_cierre);
        $audit = AuditoriaSistema::query()->where('accion', 'ANULACION_RECIBO_COMPROBANTE')->latest('id')->firstOrFail();
        $this->assertTrue($audit->valores_nuevos_json['caja_original_cerrada']);
        $this->assertDatabaseHas('notificaciones_usuario', [
            'user_id' => $this->guardianUser->id, 'tipo' => 'pago_anulado', 'url_accion' => '/portal/estado-cuenta',
        ]);
        $this->assertDatabaseHas('cuentas_por_cobrar', ['id' => $account->id, 'saldo_pendiente' => number_format($initialBalance, 2, '.', '')]);
        $this->assertDatabaseHas('auditoria_sistema', [
            'institucion_id' => $this->institution->id, 'accion' => 'ANULACION_RECIBO_COMPROBANTE', 'tabla_afectada' => 'pagos_recibos',
        ]);

        $this->postJson('/tesoreria/caja/abrir', ['monto_inicial' => '100.00'])->assertCreated();
        $second = CuentaPorCobrar::query()->where('matricula_id', $enrollment->id)->where('saldo_pendiente', '>', 0)->firstOrFail();
        $secondAmount = number_format(min((float) $second->saldo_pendiente, 10), 2, '.', '');
        $secondPayment = $this->postJson('/tesoreria/caja/cobrar', [
            'matricula_id' => $enrollment->id, 'metodo_pago' => 'efectivo', 'tipo_comprobante' => 'boleta',
            'cliente_tipo_doc' => 'DNI', 'cliente_num_doc' => $enrollment->estudiante->numero_documento,
            'cliente_nombre_razon' => $enrollment->estudiante->nombres.' '.$enrollment->estudiante->apellido_paterno,
            'detalles' => [['cuenta_por_cobrar_id' => $second->id, 'monto_aplicado' => $secondAmount]],
        ])->assertCreated();
        $secondPaymentId = (int) $secondPayment->json('data.id');
        $receipt = PagoRecibo::query()->findOrFail($secondPaymentId);
        $receipt->comprobante()->update(['estado_sunat' => 'aceptado']);
        $this->postJson("/tesoreria/caja/pagos/{$secondPaymentId}/anular")->assertOk();
        $this->assertDatabaseHas('pagos_recibos', ['id' => $secondPaymentId, 'estado' => 'anulado']);
        $this->assertDatabaseHas('comprobantes_electronicos', [
            'pago_id' => $secondPaymentId,
            'tipo_comprobante' => 'nota_credito',
            'motivo_nota_credito_codigo' => '01',
        ]);
    }

    public function test_duplicate_charge_ids_are_rejected_by_request_and_service(): void
    {
        $this->actingAs($this->director);
        $enrollment = $this->enrollmentForLevel('Inicial');
        $account = CuentaPorCobrar::query()->where('matricula_id', $enrollment->id)->where('saldo_pendiente', '>', 0)->firstOrFail();
        $balance = $account->saldo_pendiente;
        $paymentsBefore = PagoRecibo::query()->count();
        $detail = ['cuenta_por_cobrar_id' => $account->id, 'monto_aplicado' => '1.00'];
        $payload = [
            'matricula_id' => $enrollment->id, 'metodo_pago' => 'efectivo', 'tipo_comprobante' => 'boleta',
            'cliente_tipo_doc' => 'DNI', 'cliente_num_doc' => $enrollment->estudiante->numero_documento,
            'cliente_nombre_razon' => 'Familia QA', 'detalles' => [$detail, $detail],
        ];
        $this->postJson('/tesoreria/caja/cobrar', $payload)->assertUnprocessable()->assertJsonValidationErrors('detalles.1.cuenta_por_cobrar_id');

        try {
            app(TreasuryService::class)->collectPayment($this->institution, $this->mainSite, $this->schoolYear, $this->director, $payload);
            $this->fail('El servicio debió rechazar una cuota duplicada.');
        } catch (InstitutionalRuleViolation $exception) {
            $this->assertSame(422, $exception->status);
        }

        $this->assertSame($paymentsBefore, PagoRecibo::query()->count());
        $this->assertSame($balance, $account->fresh()->saldo_pendiente);
    }

    public function test_treasury_role_can_read_but_cannot_manage_after_real_permission_revocation(): void
    {
        $cashier = User::query()->where('email', 'tesoreria@innova-ebr.demo')->firstOrFail();
        $role = $this->role('administrativo_tesoreria');
        $view = Permission::query()->where('name', 'administrativa.tesoreria.ver')->firstOrFail();

        $this->actingAs($this->director)->putJson('/institucional/roles/'.$role->id.'/permisos', [
            'permission_ids' => [$view->id],
        ])->assertOk();

        $this->actingAs($cashier)->get('/tesoreria/caja')->assertOk();
        $this->postJson('/tesoreria/conceptos', [
            'codigo_interno' => 'QA-REVOKED-CASHIER', 'nombre' => 'No debe crear', 'tipo' => 'otro',
            'monto_base' => '10.00', 'afecto_mora' => false, 'mora_diaria' => '0.00', 'activo' => true,
        ])->assertForbidden();
        $this->assertDatabaseMissing('conceptos_cobro', [
            'institucion_id' => $this->institution->id, 'codigo_interno' => 'QA-REVOKED-CASHIER',
        ]);
    }
}
