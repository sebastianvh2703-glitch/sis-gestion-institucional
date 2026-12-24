@extends('layouts.app')

@section('title', 'Caja y cobranza')

@section('content')
    <div class="ui-treasury-social ui-ts-cash">
        <x-ui.page-header title="Caja y cobranza" description="Recibe pagos, concilia saldos y emite comprobantes con trazabilidad." eyebrow="Administrativa · Tesorería" class="treasury-heading">
            <x-slot:actions><x-ui.badge variant="info" class="treasury-plan-stamp"><i class="fa-solid fa-lock-open" aria-hidden="true"></i>Plan {{ $suscripcionActiva?->plan?->nombre ?? 'vigente' }}</x-ui.badge></x-slot:actions>
        </x-ui.page-header>

    <section class="cashdesk-workspace" data-cash-workspace
        data-open-url="{{ $openUrl }}" data-close-url="{{ $closeUrl }}" data-summary-url="{{ $summaryUrl }}"
        data-search-url="{{ $searchUrl }}" data-collect-url="{{ $collectUrl }}" data-payment-base="{{ $resourceBase }}"
        data-ticket-base="{{ url('/tesoreria/movimientos/comprobantes') }}" data-csrf="{{ csrf_token() }}">
        @if(!$cashbox)
            <section class="cashbox-panel cashbox-closed-panel">
                <div class="cashbox-mark"><i class="fa-solid fa-vault"></i></div>
                <div class="cashbox-copy"><span class="section-kicker">CAJA DE LA SEDE ACTIVA</span><x-ui.badge variant="neutral">Cerrada</x-ui.badge><h2>Abre una caja para iniciar operaciones</h2><p>Solo puedes mantener una caja abierta a la vez. El efectivo esperado se calcula con el saldo inicial, cobros en efectivo y egresos.</p></div>
                <form class="cash-open-form" data-cash-open-form novalidate>
                    <label class="form-field"><span>Monto inicial *</span><div class="input-group"><span class="input-group-text">S/</span><input class="form-control" type="number" name="monto_inicial" min="0" step="0.01" value="0.00" required></div></label>
                    <label class="form-field"><span>Nota de apertura</span><input class="form-control" name="observaciones" maxlength="5000" placeholder="Fondo de caja, responsable…"></label>
                    <button type="submit" class="btn btn-primary app-primary-button" data-cash-open-submit><i class="fa-solid fa-lock-open me-2"></i>Abrir caja</button>
                </form>
            </section>
        @else
            <section class="cashbox-panel cashbox-active-panel">
                <div class="cashbox-active-icon"><i class="fa-solid fa-cash-register"></i></div>
                <div class="cashbox-copy"><span class="section-kicker">CAJA ABIERTA · #<span class="tabular-nums">{{ $cashbox->id }}</span></span><h2>{{ $cashbox->fecha_apertura?->format('d/m/Y H:i') }} <x-ui.badge variant="success">Abierta · Operativa</x-ui.badge></h2><p>Fondo inicial: <span class="tabular-nums">S/ {{ $cashbox->monto_inicial }}</span> · {{ auth()->user()->name }}</p></div>
                <x-ui.stat-card label="Efectivo esperado" :value="'S/ '.$cash_estimate" icon="fa-solid fa-vault" :value-attributes="['data-cash-estimate' => '']" hint="Actualizado al consultar el resumen" class="cashbox-balance" />
                <form class="cash-close-form" data-cash-close-form novalidate>
                    <label class="form-field"><span>Efectivo contado *</span><div class="input-group"><span class="input-group-text">S/</span><input class="form-control" type="number" name="monto_fisico_declarado" min="0" step="0.01" required></div></label>
                    <label class="form-field"><span>Observación de cierre</span><input class="form-control" name="observaciones" maxlength="5000" placeholder="Diferencia, arqueo…"></label>
                    <button type="submit" class="btn btn-outline-danger" data-cash-close-submit><i class="fa-solid fa-lock me-2"></i>Revisar y cerrar caja</button>
                </form>
            </section>
        @endif

        <section class="records-panel cash-search-panel">
            <div class="records-toolbar"><div><span class="section-kicker">COBRO DE PENSIONES Y SERVICIOS</span><h2>Buscar estudiante o apoderado</h2><p class="cash-search-hint">Busca por DNI, código SIAGIE o nombre. Los montos solo se muestran a personal autorizado.</p></div></div>
            <form class="cash-search-form" data-cash-search-form><label class="form-field flex-grow-1"><span>Estudiante / apoderado</span><div class="input-group"><span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span><input class="form-control" data-cash-search-input name="q" minlength="2" placeholder="DNI, código SIAGIE o apellidos…" autocomplete="off"></div></label><button class="btn btn-primary app-primary-button" type="submit" data-cash-search-submit><i class="fa-solid fa-magnifying-glass me-2"></i>Buscar cuotas</button></form>
            <div class="cash-debtor-results" data-cash-results hidden></div>
            <div class="cash-search-empty" data-cash-empty><i class="fa-solid fa-receipt"></i><strong>Sin búsqueda activa</strong><span>Ingresa al menos dos caracteres para encontrar cuotas pendientes o vencidas.</span></div>
        </section>

        @if($cash_history->isNotEmpty())
            <section class="records-panel cash-history-panel"><div class="records-toolbar"><div><span class="section-kicker">CONTROL DE CAJA</span><h2>Movimientos recientes de caja</h2></div><a class="btn btn-sm btn-outline-secondary" href="{{ route('treasury.movements.index') }}">Ver movimientos <i class="fa-solid fa-arrow-right ms-1"></i></a></div>
                <x-ui.table-shell><div class="table-responsive records-table-wrap"><table class="table records-table align-middle"><thead><tr><th>Apertura</th><th>Cajero</th><th>Monto inicial</th><th>Cierre de sistema</th><th>Declarado</th><th>Estado</th></tr></thead><tbody>
                    @foreach($cash_history as $history)
                        <tr><td class="tabular-nums">{{ $history->fecha_apertura?->format('d/m/Y H:i') }}</td><td>{{ $history->cajero?->name ?? '—' }}</td><td class="tabular-nums">S/ {{ $history->monto_inicial }}</td><td class="tabular-nums">{{ $history->monto_sistema_cierre !== null ? 'S/ '.$history->monto_sistema_cierre : '—' }}</td><td class="tabular-nums">{{ $history->monto_fisico_declarado !== null ? 'S/ '.$history->monto_fisico_declarado : '—' }}</td><td><x-ui.badge :variant="$history->estado === 'abierta' ? 'success' : 'neutral'">{{ ucfirst($history->estado) }}</x-ui.badge></td></tr>
                    @endforeach
                </tbody></table></div></x-ui.table-shell>
            </section>
        @endif
    </section>

    <div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content record-modal">
            <div class="modal-header record-modal-header"><div><span class="section-kicker">COBRANZA TRANSACCIONAL</span><h2 class="modal-title" id="paymentModalTitle">Registrar pago</h2><p class="mb-0" data-payment-student></p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <form data-payment-form novalidate><input type="hidden" name="matricula_id"><input type="hidden" name="apoderado_pagador_id">
                <div class="modal-body">
                    <div class="payment-account-list" data-payment-accounts></div>
                    <div class="payment-total-bar"><span>Importe aplicado</span><strong data-payment-total>S/ 0.00</strong><small>Puede ser un pago total o parcial. No se acepta un importe mayor al saldo actualizado.</small></div>
                    <div class="form-grid form-grid-3 payment-meta-grid">
                        <label class="form-field"><span>Medio de pago *</span><select class="form-select" name="metodo_pago" required><option value="efectivo">Efectivo</option><option value="transferencia">Transferencia</option><option value="recaudacion_bancaria">Recaudación bancaria</option><option value="tarjeta_pos">Tarjeta POS</option><option value="billetera_digital_qr">Billetera digital QR</option></select></label>
                        <label class="form-field"><span>Banco de origen</span><select class="form-select" name="banco_origen"><option value="">No aplica</option><option>BCP</option><option>BBVA</option><option>INTERBANK</option><option>SCOTIABANK</option><option>BANBIF</option><option>OTRO</option></select></label>
                        <label class="form-field"><span>N.º de operación bancaria</span><input class="form-control" name="numero_operacion_bancaria" maxlength="100"></label>
                    </div>
                    <div class="billing-document-card"><div class="billing-document-heading"><span class="section-kicker">COMPROBANTE ELECTRÓNICO</span><span class="billing-exempt-note"><i class="fa-solid fa-circle-info"></i> Educación exonerada · IGV S/ 0.00</span></div>
                        <div class="form-grid form-grid-3">
                            <label class="form-field"><span>Tipo *</span><select class="form-select" name="tipo_comprobante"><option value="boleta">Boleta</option><option value="factura">Factura</option></select></label>
                            <label class="form-field"><span>Tipo documento *</span><select class="form-select" name="cliente_tipo_doc"><option value="DNI">DNI</option><option value="CE">Carné de extranjería</option><option value="PAS">Pasaporte</option><option value="RUC">RUC</option></select></label>
                            <label class="form-field"><span>Número documento *</span><input class="form-control" name="cliente_num_doc" maxlength="20" required></label>
                            <label class="form-field form-field-wide"><span>Nombre / razón social *</span><input class="form-control" name="cliente_nombre_razon" maxlength="180" required></label>
                            <label class="form-field form-field-wide"><span>Dirección (opcional)</span><input class="form-control" name="cliente_direccion" maxlength="255"></label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer record-modal-footer"><span class="modal-footnote"><i class="fa-solid fa-lock"></i> Pago, saldos y comprobante se guardan en una transacción.</span><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary app-primary-button" type="submit" data-payment-submit><i class="fa-solid fa-check me-2"></i>Confirmar pago y emitir</button></div>
            </form>
        </div></div>
    </div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/ui-treasury-social.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/treasury/cash.js') }}" defer></script>
@endpush
