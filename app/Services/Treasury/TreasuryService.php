<?php

declare(strict_types=1);

namespace App\Services\Treasury;

use App\Contracts\Billing\ElectronicBillingGateway;
use App\Exceptions\InstitutionalRuleViolation;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\CajaChica;
use App\Models\ComprobanteElectronico;
use App\Models\ConceptoCobro;
use App\Models\CuentaPorCobrar;
use App\Models\Institucion;
use App\Models\LoteConciliacionBancaria;
use App\Models\Matricula;
use App\Models\PagoDetalle;
use App\Models\PagoRecibo;
use App\Models\ProveedorEgreso;
use App\Models\Seccion;
use App\Models\Sede;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Institutional\PlanFeatureAccess;
use App\Services\Notifications\NotificationCenterService;
use App\Support\DataTableParameters;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Throwable;

class TreasuryService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationCenterService $notifications,
        private readonly PlanFeatureAccess $planFeatures,
        private readonly ElectronicBillingGateway $billingGateway,
    ) {}

    /** @return array<string, mixed> */
    public function conceptsPage(Institucion $institution, Sede $sede, AnioEscolar $year): array
    {
        $this->planFeatures->abortUnlessAllowed($institution, 'tesoreria', request());
        Gate::authorize('treasury.manage', $institution);
        $this->assertContext($institution, $sede, $year);

        return [
            'concepts' => ConceptoCobro::query()->forInstitution((int) $institution->id)
                ->withCount('cuentas')->orderBy('tipo')->orderBy('nombre')->get(),
            'sections' => Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->where('activo', true)->with('grado.nivel')
                ->orderBy('grado_id')->orderBy('nombre')->get(),
            'current_year' => (int) $year->anio,
        ];
    }

    /** @param array<string, mixed> $data */
    public function saveConcept(Institucion $institution, Sede $sede, AnioEscolar $year, array $data, ?int $conceptId = null): ConceptoCobro
    {
        return DB::transaction(function () use ($institution, $sede, $year, $data, $conceptId): ConceptoCobro {
            $this->planFeatures->assertEnabled($institution, 'tesoreria');
            Gate::authorize('treasury.manage', $institution);
            $this->assertContext($institution, $sede, $year);

            $concept = $conceptId === null
                ? new ConceptoCobro()
                : ConceptoCobro::query()->forInstitution((int) $institution->id)->lockForUpdate()->findOrFail($conceptId);
            if ($concept->exists && $concept->cuentas()->exists() && $concept->codigo_interno !== $data['codigo_interno']) {
                throw new InstitutionalRuleViolation('El código no se puede cambiar porque el concepto ya tiene cuotas emitidas.', 'Concepto con historial', 422);
            }
            $concept->fill(Arr::only($data, [
                'codigo_interno', 'nombre', 'tipo', 'monto_base', 'afecto_mora', 'mora_diaria',
                'codigo_producto_sunat', 'tipo_afectacion_igv', 'activo',
            ]));
            $concept->institucion_id = $institution->id;
            $concept->save();

            return $concept->loadCount('cuentas');
        });
    }

    public function deactivateConcept(Institucion $institution, Sede $sede, AnioEscolar $year, int $conceptId): void
    {
        DB::transaction(function () use ($institution, $sede, $year, $conceptId): void {
            $this->planFeatures->assertEnabled($institution, 'tesoreria');
            Gate::authorize('treasury.manage', $institution);
            $this->assertContext($institution, $sede, $year);
            $concept = ConceptoCobro::query()->forInstitution((int) $institution->id)->lockForUpdate()->findOrFail($conceptId);
            if ($concept->cuentas()->whereIn('estado', ['pendiente', 'pagado_parcial', 'vencido'])->exists()) {
                throw new InstitutionalRuleViolation('El concepto tiene cuotas pendientes. Se conservará activo hasta cerrar esos saldos.', 'Cuotas pendientes', 422);
            }
            $concept->update(['activo' => false]);
        });
    }

    /** @param array<string, mixed> $data
     * @return array{emitidas:int, omitidas:int}
     */
    public function generateFees(Institucion $institution, Sede $sede, AnioEscolar $year, array $data): array
    {
        return DB::transaction(function () use ($institution, $sede, $year, $data): array {
            $lockedInstitution = $institution;
            $this->planFeatures->assertEnabled($lockedInstitution, 'tesoreria');
            Gate::authorize('treasury.manage', $lockedInstitution);
            $this->assertContext($lockedInstitution, $sede, $year);
            $concept = ConceptoCobro::query()->forInstitution((int) $lockedInstitution->id)
                ->where('activo', true)->lockForUpdate()->findOrFail((int) $data['concepto_id']);

            $sections = Seccion::query()->forInstitution((int) $lockedInstitution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->where('activo', true);
            if (filled($data['seccion_id'] ?? null)) {
                $sections->whereKey((int) $data['seccion_id']);
            } else {
                $sections->where('grado_id', (int) $data['grado_id']);
            }
            $sectionIds = $sections->lockForUpdate()->pluck('id');
            if ($sectionIds->isEmpty()) {
                throw new InstitutionalRuleViolation('No hay secciones activas en el alcance seleccionado.', 'Sin secciones', 422);
            }

            $enrollmentQuery = Matricula::query()->forInstitution((int) $lockedInstitution->id)
                ->forSede((int) $sede->id)->forAnioEscolar((int) $year->id)
                ->whereIn('seccion_id', $sectionIds)->where('estado', 'matriculado');
            $totalEligible = (clone $enrollmentQuery)->count();
            $candidateIds = (clone $enrollmentQuery)
                ->whereDoesntHave('cuentasPorCobrar', fn ($query) => $query
                    ->where('concepto_id', $concept->id)->where('descripcion_cuota', $data['descripcion_cuota']))
                ->lockForUpdate()->pluck('id');

            $now = now();
            $baseCents = $this->moneyToCents($concept->monto_base);
            $rows = $candidateIds->map(fn ($enrollmentId): array => [
                'matricula_id' => $enrollmentId,
                'concepto_id' => $concept->id,
                'descripcion_cuota' => $data['descripcion_cuota'],
                'fecha_emision' => $data['fecha_emision'],
                'fecha_vencimiento' => $data['fecha_vencimiento'],
                'monto_original' => $this->centsToMoney($baseCents),
                'descuento_beca' => '0.00',
                'mora_acumulada' => '0.00',
                'monto_total' => $this->centsToMoney($baseCents),
                'saldo_pendiente' => $this->centsToMoney($baseCents),
                'estado' => $data['fecha_vencimiento'] < today()->toDateString() ? 'vencido' : 'pendiente',
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();
            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('cuentas_por_cobrar')->insert($chunk);
            }

            return ['emitidas' => count($rows), 'omitidas' => max(0, $totalEligible - count($rows))];
        });
    }

    /** @return array<string, mixed> */
    public function cashPage(Institucion $institution, Sede $sede, AnioEscolar $year, User $user): array
    {
        $this->planFeatures->abortUnlessAllowed($institution, 'tesoreria', request());
        Gate::authorize('treasury.view', $institution);
        $this->assertContext($institution, $sede, $year);
        $cashbox = CajaChica::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->where('usuario_cajero_id', $user->id)->where('estado', 'abierta')->latest('fecha_apertura')->first();
        $history = CajaChica::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->with('cajero:id,name')->latest('fecha_apertura')->limit(8)->get();

        return [
            'cashbox' => $cashbox,
            'cash_estimate' => $cashbox ? $this->centsToMoney($this->cashSystemCents($cashbox)) : '0.00',
            'cash_history' => $history,
            'current_year' => (int) $year->anio,
        ];
    }

    /** @param array<string, mixed> $data */
    public function openCashbox(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, array $data): CajaChica
    {
        return DB::transaction(function () use ($institution, $sede, $year, $user, $data): CajaChica {
            $lockedInstitution = $institution;
            $this->planFeatures->assertEnabled($lockedInstitution, 'tesoreria');
            Gate::authorize('treasury.manage', $lockedInstitution);
            $this->assertContext($lockedInstitution, $sede, $year);
            User::query()->lockForUpdate()->findOrFail($user->id);
            $existing = CajaChica::query()->where('usuario_cajero_id', $user->id)->where('estado', 'abierta')->lockForUpdate()->first();
            if ($existing !== null) {
                throw new InstitutionalRuleViolation('Solo puedes tener una caja abierta a la vez. Cierra primero la caja '.$existing->id.'.', 'Caja ya abierta', 422);
            }

            return CajaChica::query()->create([
                'sede_id' => $sede->id,
                'usuario_cajero_id' => $user->id,
                'fecha_apertura' => now(),
                'monto_inicial' => $data['monto_inicial'],
                'estado' => 'abierta',
                'observaciones' => $data['observaciones'] ?? null,
            ]);
        });
    }

    /** @param array<string, mixed> $data
     * @return array{cashbox:CajaChica,sistema:string,fisico:string,diferencia:string}
     */
    public function closeCashbox(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, array $data): array
    {
        return DB::transaction(function () use ($institution, $sede, $year, $user, $data): array {
            $lockedInstitution = $institution;
            $this->planFeatures->assertEnabled($lockedInstitution, 'tesoreria');
            Gate::authorize('treasury.manage', $lockedInstitution);
            $this->assertContext($lockedInstitution, $sede, $year);
            $cashbox = CajaChica::query()->forInstitution((int) $lockedInstitution->id)->forSede((int) $sede->id)
                ->where('usuario_cajero_id', $user->id)->where('estado', 'abierta')->lockForUpdate()->firstOrFail();
            $systemCents = $this->cashSystemCents($cashbox);
            $physicalCents = $this->moneyToCents($data['monto_fisico_declarado']);
            $cashbox->fill([
                'fecha_cierre' => now(),
                'monto_sistema_cierre' => $this->centsToMoney($systemCents),
                'monto_fisico_declarado' => $this->centsToMoney($physicalCents),
                'estado' => 'cerrada',
                'observaciones' => filled($data['observaciones'] ?? null) ? $data['observaciones'] : $cashbox->observaciones,
            ])->save();

            return [
                'cashbox' => $cashbox,
                'sistema' => $this->centsToMoney($systemCents),
                'fisico' => $this->centsToMoney($physicalCents),
                'diferencia' => $this->centsToMoney($physicalCents - $systemCents),
            ];
        });
    }

    /** @return array{caja:CajaChica|null,sistema:string,efectivo:string,egresos:string} */
    public function cashSummary(Institucion $institution, Sede $sede, AnioEscolar $year, User $user): array
    {
        $this->planFeatures->assertEnabled($institution, 'tesoreria');
        Gate::authorize('treasury.view', $institution);
        $this->assertContext($institution, $sede, $year);
        $cashbox = CajaChica::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->where('usuario_cajero_id', $user->id)->where('estado', 'abierta')->first();
        if ($cashbox === null) {
            return ['caja' => null, 'sistema' => '0.00', 'efectivo' => '0.00', 'egresos' => '0.00'];
        }
        $cashReceipts = $this->moneyToCents($cashbox->pagos()->where('estado', 'procesado')->where('metodo_pago', 'efectivo')->sum('monto_pagado'));
        $expenses = $this->moneyToCents($cashbox->egresos()->sum('monto'));

        return [
            'caja' => ['id' => (int) $cashbox->id, 'estado' => $cashbox->estado],
            'sistema' => $this->centsToMoney($this->moneyToCents($cashbox->monto_inicial) + $cashReceipts - $expenses),
            'efectivo' => $this->centsToMoney($cashReceipts),
            'egresos' => $this->centsToMoney($expenses),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function searchDebtors(Institucion $institution, Sede $sede, AnioEscolar $year, string $search): array
    {
        $this->planFeatures->assertEnabled($institution, 'tesoreria');
        Gate::authorize('treasury.view', $institution);
        $this->assertContext($institution, $sede, $year);
        $term = '%'.addcslashes(trim($search), '%_\\').'%';
        $institutionId = (int) $institution->id;
        $accounts = CuentaPorCobrar::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)->where('saldo_pendiente', '>', 0)
            ->whereIn('estado', ['pendiente', 'pagado_parcial', 'vencido'])
            ->where(function ($query) use ($term, $institutionId): void {
                $query->whereHas('matricula.estudiante', fn ($student) => $student
                    ->where('institucion_id', $institutionId)
                    ->where(fn ($fields) => $fields->where('numero_documento', 'like', $term)
                        ->orWhere('codigo_estudiante_siagie', 'like', $term)->orWhere('nombres', 'like', $term)
                        ->orWhere('apellido_paterno', 'like', $term)->orWhere('apellido_materno', 'like', $term)))
                    ->orWhereHas('matricula.estudiante.apoderados', fn ($guardian) => $guardian
                        ->where('institucion_id', $institutionId)
                        ->where(fn ($q) => $q->where('numero_documento', 'like', $term)->orWhere('nombres', 'like', $term)
                            ->orWhere('apellido_paterno', 'like', $term)->orWhere('apellido_materno', 'like', $term)));
            })
            ->with([
                'concepto',
                'matricula.estudiante.apoderados' => fn ($guardian) => $guardian->where('institucion_id', $institutionId),
                'matricula.seccion.grado.nivel',
            ])
            ->orderBy('fecha_vencimiento')->limit(80)->get();

        return $accounts->groupBy('matricula_id')->map(function (Collection $rows): array {
            /** @var CuentaPorCobrar $first */
            $first = $rows->first();
            $student = $first->matricula?->estudiante;

            return [
                'matricula_id' => (int) $first->matricula_id,
                'student' => [
                    'id' => (int) ($student?->id ?? 0),
                    'name' => trim(($student?->nombres ?? '').' '.($student?->apellido_paterno ?? '').' '.($student?->apellido_materno ?? '')),
                    'document' => $student?->numero_documento,
                    'code' => $student?->codigo_estudiante_siagie,
                    'section' => $first->matricula?->seccion?->grado?->nombre.' · '.$first->matricula?->seccion?->nombre,
                    'level' => $first->matricula?->seccion?->grado?->nivel?->nombre,
                ],
                'guardians' => $student?->apoderados->map(fn (Apoderado $guardian): array => [
                    'id' => (int) $guardian->id,
                    'name' => trim($guardian->nombres.' '.$guardian->apellido_paterno.' '.$guardian->apellido_materno),
                    'document' => $guardian->numero_documento,
                ])->values()->all() ?? [],
                'accounts' => $rows->map(fn (CuentaPorCobrar $account): array => $this->accountPayload($account))->values()->all(),
            ];
        })->values()->all();
    }

    /** @param array<string, mixed> $data */
    public function collectPayment(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, array $data): PagoRecibo
    {
        return DB::transaction(function () use ($institution, $sede, $year, $user, $data): PagoRecibo {
            $submittedIds = collect($data['detalles'] ?? [])->pluck('cuenta_por_cobrar_id')->map(fn ($id): int => (int) $id);
            if ($submittedIds->count() !== $submittedIds->unique()->count()) {
                throw new InstitutionalRuleViolation('Una cuota no puede repetirse dentro del mismo recibo.', 'Cuota duplicada', 422);
            }
            $lockedInstitution = $institution;
            $this->planFeatures->assertEnabled($lockedInstitution, 'tesoreria');
            Gate::authorize('treasury.manage', $lockedInstitution);
            $this->assertContext($lockedInstitution, $sede, $year, true);
            $cashbox = CajaChica::query()->forInstitution((int) $lockedInstitution->id)->forSede((int) $sede->id)
                ->where('usuario_cajero_id', $user->id)->where('estado', 'abierta')->lockForUpdate()->first();
            if ($cashbox === null) {
                throw new InstitutionalRuleViolation('Abre una caja de la sede activa antes de registrar cobros.', 'Caja cerrada', 422);
            }

            $enrollment = Matricula::query()->forInstitution((int) $lockedInstitution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->where('estado', 'matriculado')->lockForUpdate()->findOrFail((int) $data['matricula_id']);
            $accountIds = $submittedIds->unique()->values();
            $accounts = CuentaPorCobrar::query()->forInstitution((int) $lockedInstitution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->where('matricula_id', $enrollment->id)->whereIn('id', $accountIds)
                ->with('concepto')->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($accounts->count() !== $accountIds->count()) {
                throw new InstitutionalRuleViolation('Una o más cuotas no pertenecen al estudiante y contexto seleccionados.', 'Cuota fuera de contexto', 422);
            }

            $guardianId = null;
            if (filled($data['apoderado_pagador_id'] ?? null)) {
                $guardianId = Apoderado::query()->where('institucion_id', $lockedInstitution->id)
                    ->whereKey((int) $data['apoderado_pagador_id'])->lockForUpdate()->value('id');
                if ($guardianId === null) {
                    throw new InstitutionalRuleViolation('El apoderado seleccionado no pertenece a la institución activa.', 'Pagador fuera de contexto', 422);
                }
            }

            $applications = [];
            $paymentCents = 0;
            $taxableBaseCents = 0;
            $exemptCents = 0;
            $igvCents = 0;
            foreach ($data['detalles'] as $detail) {
                /** @var CuentaPorCobrar $account */
                $account = $accounts->get((int) $detail['cuenta_por_cobrar_id']);
                if ($account->estado === 'anulado' || $account->estado === 'pagado') {
                    throw new InstitutionalRuleViolation('Una cuota seleccionada ya está anulada o pagada.', 'Cuota no cobrable', 422);
                }
                $this->applyLateFee($account);
                $balanceCents = $this->moneyToCents($account->saldo_pendiente);
                $applyCents = $this->moneyToCents($detail['monto_aplicado']);
                if ($applyCents < 1 || $applyCents > $balanceCents) {
                    throw new InstitutionalRuleViolation('El monto aplicado supera el saldo pendiente de una cuota.', 'Monto fuera de saldo', 422, [
                        'cuenta_id' => (int) $account->id,
                        'saldo_pendiente' => $this->centsToMoney($balanceCents),
                    ]);
                }
                $applications[] = ['account' => $account, 'cents' => $applyCents];
                $paymentCents += $applyCents;
                if (($account->concepto?->tipo_afectacion_igv ?? '20') === '10') {
                    $lineBaseCents = $this->taxableBaseCents($applyCents);
                    $taxableBaseCents += $lineBaseCents;
                    $igvCents += $applyCents - $lineBaseCents;
                } else {
                    $exemptCents += $applyCents;
                }
            }
            if ($exemptCents + $taxableBaseCents + $igvCents !== $paymentCents) {
                throw new InstitutionalRuleViolation(
                    'El desglose tributario no coincide con el total cobrado.',
                    'Desglose tributario inválido',
                    422,
                );
            }

            $payment = PagoRecibo::query()->create([
                'sede_id' => $sede->id,
                'caja_id' => $cashbox->id,
                'apoderado_pagador_id' => $guardianId,
                'numero_operacion_interna' => 'OP-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'fecha_pago' => now(),
                'metodo_pago' => $data['metodo_pago'],
                'banco_origen' => $data['banco_origen'] ?? null,
                'numero_operacion_bancaria' => $data['numero_operacion_bancaria'] ?? null,
                'monto_pagado' => $this->centsToMoney($paymentCents),
                'estado' => 'procesado',
                'usuario_registro_id' => $user->id,
            ]);

            foreach ($applications as $application) {
                /** @var CuentaPorCobrar $account */
                $account = $application['account'];
                $newBalance = $this->moneyToCents($account->saldo_pendiente) - $application['cents'];
                PagoDetalle::query()->create([
                    'pago_id' => $payment->id,
                    'cuenta_por_cobrar_id' => $account->id,
                    'monto_aplicado' => $this->centsToMoney($application['cents']),
                ]);
                $account->saldo_pendiente = $this->centsToMoney($newBalance);
                $account->estado = $newBalance === 0 ? 'pagado' : 'pagado_parcial';
                $account->save();
            }

            $series = $data['tipo_comprobante'] === 'factura' ? $sede->serie_factura : $sede->serie_boleta;
            $lastNumber = ComprobanteElectronico::query()
                ->where('tipo_comprobante', $data['tipo_comprobante'])
                ->where('serie', $series)
                ->whereHas('pago', fn ($query) => $query->where('sede_id', $sede->id))
                ->lockForUpdate()->max('correlativo');
            $correlative = (int) ($lastNumber ?? 0) + 1;
            $voucher = ComprobanteElectronico::query()->create([
                'pago_id' => $payment->id,
                'tipo_comprobante' => $data['tipo_comprobante'],
                'serie' => $series,
                'correlativo' => $correlative,
                'cliente_tipo_doc' => $data['cliente_tipo_doc'],
                'cliente_num_doc' => $data['cliente_num_doc'],
                'cliente_nombre_razon' => $data['cliente_nombre_razon'],
                'cliente_direccion' => $data['cliente_direccion'] ?? null,
                'subtotal' => $this->centsToMoney($taxableBaseCents + $exemptCents),
                'op_gravada' => $this->centsToMoney($taxableBaseCents),
                'op_exonerada' => $this->centsToMoney($exemptCents),
                'igv' => $this->centsToMoney($igvCents),
                'total' => $this->centsToMoney($paymentCents),
                'estado_sunat' => 'pendiente_envio',
            ]);
            $this->transmitComprobante($voucher);

            $payment->load(['sede', 'apoderadoPagador', 'usuarioRegistro', 'detalles.cuenta.concepto', 'comprobante']);
            $guardians = $enrollment->load('estudiante.apoderados.user')->estudiante?->apoderados
                ?->filter(fn (Apoderado $guardian): bool => (bool) $guardian->pivot?->es_responsable_economico)
                ->map(fn (Apoderado $guardian): ?User => $guardian->user)
                ->filter(fn (?User $recipient): bool => $recipient !== null)
                ->unique('id') ?? collect();
            $this->notifications->notifyMany(
                $guardians, $lockedInstitution, 'tesoreria', 'pago_confirmado', 'normal',
                'Pago registrado correctamente',
                'El colegio registró un pago asociado a una matrícula de tu familia.',
                '/portal/estado-cuenta', ['pago_id' => (int) $payment->id],
            );

            return $payment;
        });
    }

    public function voidPayment(
        Institucion $institution,
        Sede $sede,
        AnioEscolar $year,
        User $actor,
        int $paymentId,
        string $cancellationReason = 'Anulación de la operación',
    ): PagoRecibo
    {
        return DB::transaction(function () use ($institution, $sede, $year, $actor, $paymentId, $cancellationReason): PagoRecibo {
            $lockedInstitution = $institution;
            $this->planFeatures->assertEnabled($lockedInstitution, 'tesoreria');
            Gate::authorize('treasury.manage', $lockedInstitution);
            $this->assertContext($lockedInstitution, $sede, $year);
            $payment = PagoRecibo::query()->forInstitution((int) $lockedInstitution->id)->forSede((int) $sede->id)
                ->with('comprobantes')->lockForUpdate()->findOrFail($paymentId);
            if ($payment->estado !== 'procesado') {
                throw new InstitutionalRuleViolation('El recibo ya fue anulado.', 'Recibo ya anulado', 422);
            }
            $originalVoucher = $payment->comprobantes
                ->first(fn (ComprobanteElectronico $voucher): bool => in_array($voucher->tipo_comprobante, ['boleta', 'factura'], true));

            $details = PagoDetalle::query()->where('pago_id', $payment->id)->with('cuenta')->orderBy('cuenta_por_cobrar_id')->lockForUpdate()->get();
            $before = [
                'estado' => $payment->estado,
                'comprobante_estado' => $originalVoucher?->estado_sunat,
                'saldos_cuentas' => $details->map(fn (PagoDetalle $detail): array => [
                    'cuenta_id' => (int) $detail->cuenta_por_cobrar_id,
                    'saldo_pendiente' => $detail->cuenta?->saldo_pendiente,
                ])->values()->all(),
            ];
            $restoredAccounts = [];
            foreach ($details as $detail) {
                $account = CuentaPorCobrar::query()->forInstitution((int) $lockedInstitution->id)->forSede((int) $sede->id)
                    ->whereKey($detail->cuenta_por_cobrar_id)->lockForUpdate()->firstOrFail();
                $restored = min($this->moneyToCents($account->monto_total), $this->moneyToCents($account->saldo_pendiente) + $this->moneyToCents($detail->monto_aplicado));
                $account->saldo_pendiente = $this->centsToMoney($restored);
                $account->estado = $restored === 0
                    ? 'pagado'
                    : ($restored < $this->moneyToCents($account->monto_total)
                        ? 'pagado_parcial'
                        : ($account->fecha_vencimiento->lt(today()) ? 'vencido' : 'pendiente'));
                $account->save();
                $restoredAccounts[] = [
                    'cuenta_id' => (int) $account->id,
                    'saldo_pendiente' => $account->saldo_pendiente,
                    'estado' => $account->estado,
                ];
            }
            $payment->update(['estado' => 'anulado']);
            $creditNote = null;
            if ($originalVoucher !== null) {
                $originalVoucher->update(['estado_sunat' => 'anulado']);
                Sede::query()->where('institucion_id', $lockedInstitution->id)
                    ->lockForUpdate()->findOrFail($sede->id);
                $noteSeries = $originalVoucher->tipo_comprobante === 'factura'
                    ? $sede->serie_nota_credito_factura
                    : $sede->serie_nota_credito_boleta;
                $lastNumber = ComprobanteElectronico::query()
                    ->where('tipo_comprobante', 'nota_credito')
                    ->where('serie', $noteSeries)
                    ->whereHas('pago', fn (Builder $query) => $query->where('sede_id', $sede->id))
                    ->lockForUpdate()->max('correlativo');
                $creditNote = ComprobanteElectronico::query()->create([
                    'pago_id' => $payment->id,
                    'tipo_comprobante' => 'nota_credito',
                    'serie' => $noteSeries,
                    'correlativo' => (int) ($lastNumber ?? 0) + 1,
                    'cliente_tipo_doc' => $originalVoucher->cliente_tipo_doc,
                    'cliente_num_doc' => $originalVoucher->cliente_num_doc,
                    'cliente_nombre_razon' => $originalVoucher->cliente_nombre_razon,
                    'cliente_direccion' => $originalVoucher->cliente_direccion,
                    'subtotal' => $originalVoucher->subtotal,
                    'op_gravada' => $originalVoucher->op_gravada,
                    'op_exonerada' => $originalVoucher->op_exonerada,
                    'igv' => $originalVoucher->igv,
                    'total' => $originalVoucher->total,
                    'estado_sunat' => 'pendiente_envio',
                    'comprobante_referencia_id' => $originalVoucher->id,
                    'motivo_nota_credito_codigo' => '01',
                    'motivo_nota_credito_descripcion' => trim($cancellationReason) ?: 'Anulación de la operación',
                ]);
                $this->transmitComprobante($creditNote);
                $creditNote->refresh();
                $this->auditLogger->log(
                    (int) $lockedInstitution->id,
                    (int) $actor->id,
                    'NOTA_CREDITO_EMITIDA',
                    'comprobantes_electronicos',
                    (int) $creditNote->id,
                    ['comprobante_referencia_id' => (int) $originalVoucher->id],
                    [
                        'serie' => $creditNote->serie,
                        'correlativo' => (int) $creditNote->correlativo,
                        'estado_sunat' => $creditNote->estado_sunat,
                        'comprobante_referencia_id' => (int) $originalVoucher->id,
                    ],
                );
            }
            $cashboxWasClosed = false;
            if ($payment->metodo_pago === 'efectivo' && $payment->caja_id !== null) {
                $cashbox = CajaChica::query()->whereKey($payment->caja_id)->lockForUpdate()->first();
                if ($cashbox?->estado === 'cerrada') {
                    $cashboxWasClosed = true;
                }
            }

            $this->auditLogger->log(
                (int) $lockedInstitution->id, (int) $actor->id, 'ANULACION_RECIBO_COMPROBANTE', 'pagos_recibos', (int) $payment->id,
                $before,
                [
                    'estado' => $payment->estado,
                    'comprobante_estado' => $originalVoucher?->fresh()?->estado_sunat,
                    'nota_credito_id' => $creditNote?->id,
                    'saldos_cuentas' => $restoredAccounts,
                    'caja_original_cerrada' => $cashboxWasClosed,
                ],
            );

            $payment->load(['comprobante', 'comprobantes', 'detalles.cuenta.matricula.estudiante.apoderados.user']);
            $guardians = $payment->detalles->flatMap(fn (PagoDetalle $detail) => $detail->cuenta?->matricula?->estudiante?->apoderados ?? [])
                ->filter(fn (Apoderado $guardian): bool => (bool) $guardian->pivot?->es_responsable_economico)
                ->map(fn (Apoderado $guardian): ?User => $guardian->user)
                ->filter(fn (?User $recipient): bool => $recipient !== null)
                ->unique('id')->values();
            $this->notifications->notifyMany(
                $guardians, $lockedInstitution, 'tesoreria', 'pago_anulado', 'alta',
                'Se actualizó un recibo',
                'Un recibo asociado a tu familia fue anulado. Ingresa al portal para consultar el estado de cuenta.',
                '/portal/estado-cuenta', ['pago_id' => (int) $payment->id],
            );

            return $payment;
        });
    }

    /** @param array<string, mixed> $filters
     * @return array{comprobantes:Collection,egresos:Collection,cajas:Collection,lotes:Collection}
     */
    public function movementsPage(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, array $filters): array
    {
        $this->planFeatures->abortUnlessAllowed($institution, 'tesoreria', request());
        Gate::authorize('treasury.view', $institution);
        $this->assertContext($institution, $sede, $year);
        return [
            'receipts_count' => $this->applyReceiptFilters($this->receiptQuery($institution, $sede, $year), $filters)->count(),
            'expenses_count' => $this->applyExpenseFilters($this->expenseQuery($institution, $sede, $year), $filters)->count(),
            'cajas' => CajaChica::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->with(['cajero:id,name', 'sede:id,nombre'])->latest('fecha_apertura')->limit(30)->get(),
            'openCashbox' => CajaChica::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->where('usuario_cajero_id', $user->id)->where('estado', 'abierta')->first(),
            'lotes' => LoteConciliacionBancaria::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->with('usuario:id,name')->latest('fecha_proceso')->limit(30)->get(),
            'current_year' => (int) $year->anio,
        ];
    }

    /** @param array<string, mixed> $filters
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:array<int,array<string,mixed>>}
     */
    public function receiptDataTable(
        Institucion $institution,
        Sede $sede,
        AnioEscolar $year,
        DataTableParameters $parameters,
        array $filters,
    ): array {
        $this->authorizeMovements($institution, $sede, $year);
        $base = $this->receiptQuery($institution, $sede, $year);
        $recordsTotal = (clone $base)->count();
        $query = $this->applyReceiptFilters(clone $base, $filters);
        $this->searchReceipts($query, $parameters->search);
        $recordsFiltered = (clone $query)->count();
        $rows = $query->with(['pago.apoderadoPagador', 'pago.usuarioRegistro', 'pago.detalles.cuenta.matricula.estudiante'])
            ->orderBy($parameters->orderColumn ?? 'comprobantes_electronicos.created_at', $parameters->orderDirection)
            ->orderBy('comprobantes_electronicos.id')
            ->offset($parameters->start)->limit($parameters->length)->get();

        $canManage = Gate::allows('treasury.manage', $institution);
        $data = $rows->map(static function (ComprobanteElectronico $document) use ($canManage): array {
            $payment = $document->pago;
            $detail = $payment?->detalles->first();
            $student = $detail?->cuenta?->matricula?->estudiante;

            return [
                'id' => (int) $document->id,
                'pago_id' => (int) ($payment?->id ?? 0),
                'serie' => $document->serie,
                'correlativo' => (int) $document->correlativo,
                'tipo_comprobante' => $document->tipo_comprobante,
                'cliente' => $document->cliente_nombre_razon,
                'cliente_tipo_doc' => $document->cliente_tipo_doc,
                'cliente_num_doc' => $document->cliente_num_doc,
                'estudiante' => trim(($student?->nombres ?? '').' '.($student?->apellido_paterno ?? '')) ?: '—',
                'concepto' => $detail?->cuenta?->descripcion_cuota ?? 'Pago aplicado',
                'total' => $document->total,
                'igv' => $document->igv,
                'estado_sunat' => $document->estado_sunat,
                'can_resend' => $canManage && in_array($document->estado_sunat, ['pendiente_envio', 'rechazado'], true),
                'pago_estado' => $payment?->estado,
                'created_at' => $document->created_at?->toIso8601String(),
                'ticket_url' => url('/tesoreria/movimientos/comprobantes/'.$document->id.'/ticket'),
                'resend_url' => url('/tesoreria/movimientos/comprobantes/'.$document->id.'/reenviar-sunat'),
                'void_url' => url('/tesoreria/caja/pagos/'.($payment?->id ?? 0).'/anular'),
            ];
        })->all();

        return $parameters->response($recordsTotal, $recordsFiltered, $data);
    }

    /** @param array<string, mixed> $filters
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:array<int,array<string,mixed>>}
     */
    public function expenseDataTable(
        Institucion $institution,
        Sede $sede,
        AnioEscolar $year,
        DataTableParameters $parameters,
        array $filters,
    ): array {
        $this->authorizeMovements($institution, $sede, $year);
        $base = $this->expenseQuery($institution, $sede, $year);
        $recordsTotal = (clone $base)->count();
        $query = $this->applyExpenseFilters(clone $base, $filters);
        $this->searchExpenses($query, $parameters->search);
        $recordsFiltered = (clone $query)->count();
        $rows = $query->with(['caja', 'usuarioRegistro'])
            ->orderBy($parameters->orderColumn ?? 'fecha_egreso', $parameters->orderDirection)
            ->orderBy('proveedores_egresos.id')
            ->offset($parameters->start)->limit($parameters->length)->get();

        $data = $rows->map(static fn (ProveedorEgreso $expense): array => [
            'id' => (int) $expense->id,
            'fecha_egreso' => $expense->fecha_egreso?->format('Y-m-d'),
            'razon_social' => $expense->razon_social_proveedor,
            'ruc' => $expense->ruc_proveedor ?: 'Sin RUC',
            'concepto' => $expense->concepto_egreso,
            'tipo_documento' => $expense->tipo_documento_sustento,
            'numero_documento' => $expense->numero_documento,
            'caja_id' => $expense->caja_id,
            'monto' => $expense->monto,
            'usuario' => $expense->usuarioRegistro?->name ?? '—',
        ])->all();

        return $parameters->response($recordsTotal, $recordsFiltered, $data);
    }

    private function authorizeMovements(Institucion $institution, Sede $sede, AnioEscolar $year): void
    {
        $this->planFeatures->abortUnlessAllowed($institution, 'tesoreria', request());
        Gate::authorize('treasury.view', $institution);
        $this->assertContext($institution, $sede, $year);
    }

    private function receiptQuery(Institucion $institution, Sede $sede, AnioEscolar $year): Builder
    {
        return ComprobanteElectronico::query()->whereHas('pago', fn (Builder $payment) => $payment
            ->where('sede_id', $sede->id)
            ->whereHas('sede', fn (Builder $site) => $site->where('institucion_id', $institution->id))
            ->whereHas('detalles.cuenta', fn (Builder $account) => $account->forAnioEscolar((int) $year->id)));
    }

    private function expenseQuery(Institucion $institution, Sede $sede, AnioEscolar $year): Builder
    {
        return ProveedorEgreso::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->where('fecha_egreso', '>=', $year->fecha_inicio->toDateString())
            ->where('fecha_egreso', '<', $year->fecha_fin->addDay()->toDateString());
    }

    /** @param array<string, mixed> $filters */
    private function applyReceiptFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when(filled($filters['estado_sunat'] ?? null), fn (Builder $builder) => $builder->where('comprobantes_electronicos.estado_sunat', $filters['estado_sunat']))
            ->when(filled($filters['desde'] ?? null), fn (Builder $builder) => $builder->where('comprobantes_electronicos.created_at', '>=', $filters['desde'].' 00:00:00'))
            ->when(filled($filters['hasta'] ?? null), fn (Builder $builder) => $builder->where('comprobantes_electronicos.created_at', '<', CarbonImmutable::parse($filters['hasta'])->addDay()->toDateString().' 00:00:00'));
    }

    /** @param array<string, mixed> $filters */
    private function applyExpenseFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when(filled($filters['desde'] ?? null), fn (Builder $builder) => $builder->where('fecha_egreso', '>=', $filters['desde']))
            ->when(filled($filters['hasta'] ?? null), fn (Builder $builder) => $builder->where(
                'fecha_egreso', '<', CarbonImmutable::parse($filters['hasta'])->addDay()->toDateString(),
            ));
    }

    private function searchReceipts(Builder $query, string $search): void
    {
        if ($search === '') return;
        $pattern = '%'.DataTableParameters::escapeLike($search).'%';
        $query->where(function (Builder $builder) use ($pattern): void {
            foreach (['serie', 'cliente_nombre_razon', 'cliente_num_doc', 'estado_sunat'] as $column) {
                $builder->orWhereRaw("comprobantes_electronicos.{$column} LIKE ? ESCAPE '!'", [$pattern]);
            }
            $builder->orWhereRaw("CAST(comprobantes_electronicos.correlativo AS CHAR) LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('pago', fn (Builder $payment) => $payment
                    ->whereRaw("pagos_recibos.numero_operacion_interna LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('detalles.cuenta.matricula.estudiante', function (Builder $student) use ($pattern): void {
                        $student->where(function (Builder $terms) use ($pattern): void {
                            foreach (['nombres', 'apellido_paterno', 'apellido_materno'] as $column) {
                                $terms->orWhereRaw("estudiantes.{$column} LIKE ? ESCAPE '!'", [$pattern]);
                            }
                        });
                    }));
        });
    }

    private function searchExpenses(Builder $query, string $search): void
    {
        if ($search === '') return;
        $pattern = '%'.DataTableParameters::escapeLike($search).'%';
        $query->where(function (Builder $builder) use ($pattern): void {
            foreach (['razon_social_proveedor', 'ruc_proveedor', 'concepto_egreso', 'numero_documento'] as $column) {
                $builder->orWhereRaw("proveedores_egresos.{$column} LIKE ? ESCAPE '!'", [$pattern]);
            }
            $builder->orWhereHas('usuarioRegistro', fn (Builder $user) => $user->whereRaw("users.name LIKE ? ESCAPE '!'", [$pattern]));
        });
    }

    /** @param array<string, mixed> $data */
    public function storeExpense(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, array $data): ProveedorEgreso
    {
        return DB::transaction(function () use ($institution, $sede, $year, $user, $data): ProveedorEgreso {
            $lockedInstitution = $institution;
            $this->planFeatures->assertEnabled($lockedInstitution, 'tesoreria');
            Gate::authorize('treasury.manage', $lockedInstitution);
            $this->assertContext($lockedInstitution, $sede, $year);
            $cashbox = CajaChica::query()->forInstitution((int) $lockedInstitution->id)->forSede((int) $sede->id)
                ->where('usuario_cajero_id', $user->id)->where('estado', 'abierta')->lockForUpdate()->first();
            if ($cashbox === null) {
                throw new InstitutionalRuleViolation('Abre una caja de la sede activa antes de registrar un egreso.', 'Caja cerrada', 422);
            }

            return ProveedorEgreso::query()->create([
                ...Arr::only($data, ['ruc_proveedor', 'razon_social_proveedor', 'concepto_egreso', 'tipo_documento_sustento', 'numero_documento', 'monto', 'fecha_egreso']),
                'sede_id' => $sede->id,
                'caja_id' => $cashbox->id,
                'usuario_registro_id' => $user->id,
            ])->load(['caja', 'usuarioRegistro']);
        });
    }

    public function ticket(Institucion $institution, Sede $sede, AnioEscolar $year, int $documentId): array
    {
        $this->planFeatures->abortUnlessAllowed($institution, 'tesoreria', request());
        Gate::authorize('treasury.view', $institution);
        $this->assertContext($institution, $sede, $year);
        $document = ComprobanteElectronico::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->with([
                'referencia',
                'pago.sede',
                'pago.usuarioRegistro',
                'pago.apoderadoPagador',
                'pago.detalles.cuenta.concepto',
                'pago.detalles.cuenta.matricula.estudiante',
            ])
            ->findOrFail($documentId);

        return ['institution' => $institution, 'document' => $document];
    }

    public function resendComprobante(
        Institucion $institution,
        Sede $sede,
        AnioEscolar $year,
        User $actor,
        int $documentId,
    ): ComprobanteElectronico {
        return DB::transaction(function () use ($institution, $sede, $year, $actor, $documentId): ComprobanteElectronico {
            $this->planFeatures->assertEnabled($institution, 'tesoreria');
            Gate::authorize('treasury.manage', $institution);
            $this->assertContext($institution, $sede, $year);
            $document = ComprobanteElectronico::query()->forInstitution((int) $institution->id)
                ->forSede((int) $sede->id)
                ->with(['referencia', 'pago.sede.institucion', 'pago.detalles.cuenta.concepto'])
                ->lockForUpdate()->findOrFail($documentId);
            if (! in_array($document->estado_sunat, ['pendiente_envio', 'rechazado'], true)) {
                throw new InstitutionalRuleViolation(
                    'Solo se pueden reenviar comprobantes pendientes o rechazados.',
                    'Reenvío no permitido',
                    422,
                );
            }
            $before = [
                'estado_sunat' => $document->estado_sunat,
                'sunat_codigo_respuesta' => $document->sunat_codigo_respuesta,
            ];
            $this->transmitComprobante($document);
            $document->refresh();
            $this->auditLogger->log(
                (int) $institution->id,
                (int) $actor->id,
                'REENVIO_COMPROBANTE_SUNAT',
                'comprobantes_electronicos',
                (int) $document->id,
                $before,
                [
                    'estado_sunat' => $document->estado_sunat,
                    'sunat_codigo_respuesta' => $document->sunat_codigo_respuesta,
                ],
            );

            return $document;
        });
    }

    /** @return array<string, mixed> */
    private function accountPayload(CuentaPorCobrar $account): array
    {
        $amounts = $this->projectLateFee($account, $account->concepto);
        $overdue = $account->fecha_vencimiento->lt(today()) && (int) $amounts['saldo_cents'] > 0;

        return [
            'id' => (int) $account->id,
            'description' => $account->descripcion_cuota,
            'concept' => $account->concepto?->nombre,
            'issued' => $account->fecha_emision?->format('Y-m-d'),
            'due' => $account->fecha_vencimiento?->format('Y-m-d'),
            'original' => $account->monto_original,
            'late_fee' => $this->centsToMoney((int) $amounts['mora_cents']),
            'balance' => $this->centsToMoney((int) $amounts['saldo_cents']),
            'status' => $overdue ? 'vencido' : $account->estado,
        ];
    }

    /** @return array{mora_cents:int,total_cents:int,saldo_cents:int} */
    private function projectLateFee(CuentaPorCobrar $account, ?ConceptoCobro $concept): array
    {
        $moraCents = $this->moneyToCents($account->mora_acumulada);
        $totalCents = $this->moneyToCents($account->monto_total);
        $saldoCents = $this->moneyToCents($account->saldo_pendiente);
        if ($concept?->afecto_mora && $account->fecha_vencimiento->lt(today()) && ! in_array($account->estado, ['pagado', 'anulado'], true)) {
            $days = (int) $account->fecha_vencimiento->diffInDays(today());
            $desiredLate = $this->moneyToCents($concept->mora_diaria) * $days;
            $increase = max(0, $desiredLate - $moraCents);
            $moraCents += $increase;
            $totalCents += $increase;
            $saldoCents += $increase;
        }

        return ['mora_cents' => $moraCents, 'total_cents' => $totalCents, 'saldo_cents' => $saldoCents];
    }

    private function applyLateFee(CuentaPorCobrar $account): void
    {
        $amounts = $this->projectLateFee($account, $account->concepto);
        $increase = (int) $amounts['mora_cents'] - $this->moneyToCents($account->mora_acumulada);
        if ($increase <= 0) {
            return;
        }
        $account->mora_acumulada = $this->centsToMoney((int) $amounts['mora_cents']);
        $account->monto_total = $this->centsToMoney((int) $amounts['total_cents']);
        $account->saldo_pendiente = $this->centsToMoney((int) $amounts['saldo_cents']);
        $account->estado = $this->moneyToCents($account->saldo_pendiente) < $this->moneyToCents($account->monto_total)
            ? 'pagado_parcial'
            : 'vencido';
        $account->save();
    }

    private function cashSystemCents(CajaChica $cashbox): int
    {
        $received = $this->moneyToCents($cashbox->pagos()->where('estado', 'procesado')
            ->where('metodo_pago', 'efectivo')->sum('monto_pagado'));
        $expenses = $this->moneyToCents($cashbox->egresos()->sum('monto'));

        return $this->moneyToCents($cashbox->monto_inicial) + $received - $expenses;
    }

    private function assertContext(Institucion $institution, Sede $sede, AnioEscolar $year, bool $lock = false): void
    {
        $sedeQuery = Sede::query()->where('institucion_id', $institution->id)->where('activo', true);
        $yearQuery = AnioEscolar::query()->where('institucion_id', $institution->id)->where('estado', 'activo');
        if ($lock) {
            $sedeQuery->lockForUpdate();
        }
        $sedeQuery->findOrFail($sede->id);
        $yearQuery->findOrFail($year->id);
    }

    private function transmitComprobante(ComprobanteElectronico $document): void
    {
        try {
            $result = $document->tipo_comprobante === 'nota_credito'
                ? $this->billingGateway->emitCreditNote($document)
                : $this->billingGateway->emitVoucher($document);
            if (! in_array($result->estadoSunat, ['aceptado', 'rechazado'], true)) {
                throw new \UnexpectedValueException('El gateway devolvió un estado SUNAT no admitido.');
            }
        } catch (Throwable $exception) {
            $document->update([
                'estado_sunat' => 'pendiente_envio',
                'sunat_codigo_respuesta' => null,
                'sunat_mensaje_respuesta' => 'Error de transmisión: '.Str::limit($exception->getMessage(), 900, ''),
                'mensaje_respuesta_sunat' => 'Error de transmisión: '.Str::limit($exception->getMessage(), 900, ''),
                'sunat_enviado_at' => null,
            ]);

            return;
        }

        $document->update([
            'estado_sunat' => $result->estadoSunat,
            'hash_cpe' => $result->hashCpe,
            'sunat_codigo_respuesta' => $result->codigoRespuesta,
            'sunat_mensaje_respuesta' => $result->mensajeRespuesta,
            'mensaje_respuesta_sunat' => $result->mensajeRespuesta,
            'sunat_enviado_at' => now(),
            'payload_sunat_json' => $result->payload,
        ]);
    }

    private function taxableBaseCents(int $grossCents): int
    {
        $rateBasisPoints = $this->moneyToCents((string) config('billing.igv_rate', 18));
        if ($rateBasisPoints < 0) {
            throw new InstitutionalRuleViolation('La tasa de IGV configurada no puede ser negativa.', 'Tasa IGV inválida', 500);
        }
        if ($rateBasisPoints === 0) {
            return $grossCents;
        }

        $denominator = 10000 + $rateBasisPoints;

        return intdiv(($grossCents * 10000) + intdiv($denominator, 2), $denominator);
    }

    private function moneyToCents(mixed $amount): int
    {
        $value = trim((string) ($amount ?? '0'));
        if (! preg_match('/^-?\d+(?:\.\d{1,2})?$/', $value)) {
            throw new InstitutionalRuleViolation('Se recibió un monto monetario con formato inválido.', 'Monto inválido', 422);
        }
        $negative = str_starts_with($value, '-');
        $unsigned = ltrim($value, '-');
        [$whole, $fraction] = array_pad(explode('.', $unsigned, 2), 2, '');
        $cents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');

        return $negative ? -$cents : $cents;
    }

    private function centsToMoney(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);
        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
