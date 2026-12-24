@extends('layouts.app')

@section('title', 'Comprobantes y egresos')

@section('content')
    <div class="ui-treasury-social ui-ts-movements">
        <x-ui.page-header title="Comprobantes y movimientos" description="Consulta documentos emitidos, egresos por caja y cierres de la sede." eyebrow="Administrativa · Tesorería" class="treasury-heading">
            <x-slot:actions>
                <div class="treasury-expense-action">
                    <button class="btn btn-primary app-primary-button" type="button" data-open-expense @disabled(!$openCashbox) @if(!$openCashbox) aria-describedby="expense-cashbox-note" title="Abre una caja de la sede activa para registrar egresos." @endif><i class="fa-solid fa-arrow-up-from-bracket me-2"></i>Registrar egreso</button>
                    @unless($openCashbox)<small id="expense-cashbox-note" class="form-text">Abre una caja en Caja y cobranza para habilitar el registro de egresos.</small>@endunless
                </div>
            </x-slot:actions>
        </x-ui.page-header>

    <section class="records-panel treasury-movements-panel" data-movements-workspace data-expense-url="{{ $expenseUrl }}" data-receipts-source="{{ $receiptsDataUrl }}" data-expenses-source="{{ $expensesDataUrl }}">
        <form class="treasury-filters" method="GET" action="{{ route('treasury.movements.index') }}" data-treasury-filters>
            <label class="form-field"><span>Desde</span><input class="form-control" type="date" name="desde" value="{{ request('desde') }}"></label>
            <label class="form-field"><span>Hasta</span><input class="form-control" type="date" name="hasta" value="{{ request('hasta') }}"></label>
            <label class="form-field"><span>Estado SUNAT</span><select class="form-select" name="estado_sunat"><option value="">Todos</option>@foreach(['pendiente_envio' => 'Pendiente de envío', 'aceptado' => 'Aceptado', 'rechazado' => 'Rechazado', 'anulado' => 'Anulado'] as $value => $label)<option value="{{ $value }}" @selected(request('estado_sunat') === $value)>{{ $label }}</option>@endforeach</select></label>
            <button class="btn btn-outline-primary" type="submit"><i class="fa-solid fa-filter me-2"></i>Aplicar</button>
            @if(request()->hasAny(['desde','hasta','estado_sunat']))<a class="btn btn-light" href="{{ route('treasury.movements.index') }}">Limpiar</a>@endif
        </form>

        <ul class="nav nav-tabs treasury-tabs" role="tablist">
            <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabReceipts" type="button" role="tab"><i class="fa-solid fa-file-invoice me-2"></i>Comprobantes <span>{{ $receipts_count }}</span></button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabExpenses" type="button" role="tab"><i class="fa-solid fa-arrow-up-from-bracket me-2"></i>Egresos <span>{{ $expenses_count }}</span></button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCash" type="button" role="tab"><i class="fa-solid fa-cash-register me-2"></i>Cajas <span>{{ $cajas->count() }}</span></button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabReconciliation" type="button" role="tab"><i class="fa-solid fa-building-columns me-2"></i>Conciliaciones <span>{{ $lotes->count() }}</span></button></li>
        </ul>

        <div class="tab-content treasury-tab-content">
            <div class="tab-pane fade show active" id="tabReceipts" role="tabpanel">
                <x-ui.table-shell><div class="table-responsive records-table-wrap"><table class="table records-table align-middle" id="treasuryReceiptsTable"><thead><tr><th>Comprobante</th><th>Pagador</th><th>Estudiante / concepto</th><th class="text-end">Total</th><th>Estado SUNAT</th><th class="text-end">Acciones</th></tr></thead><tbody></tbody></table></div></x-ui.table-shell>
            </div>
            <div class="tab-pane fade" id="tabExpenses" role="tabpanel">
                <x-ui.table-shell density="compact"><div class="table-responsive records-table-wrap"><table class="table records-table align-middle" id="treasuryExpensesTable"><thead><tr><th>Fecha</th><th>Proveedor</th><th>Concepto</th><th>Documento</th><th>Caja</th><th class="text-end">Monto</th><th>Registrado por</th></tr></thead><tbody></tbody></table></div></x-ui.table-shell>
            </div>
            <div class="tab-pane fade" id="tabCash" role="tabpanel">
                <x-ui.table-shell><div class="table-responsive records-table-wrap"><table class="table records-table align-middle"><thead><tr><th>Caja</th><th>Sede</th><th>Cajero</th><th>Apertura</th><th>Cierre</th><th class="text-end">Sistema</th><th class="text-end">Declarado</th><th>Estado</th></tr></thead><tbody>
                    @foreach($cajas as $cashbox)<tr><td class="tabular-nums">#{{ $cashbox->id }}</td><td>{{ $cashbox->sede?->nombre ?? $sede?->nombre }}</td><td>{{ $cashbox->cajero?->name ?? '—' }}</td><td class="tabular-nums">{{ $cashbox->fecha_apertura?->format('d/m/Y H:i') }}</td><td class="tabular-nums">{{ $cashbox->fecha_cierre?->format('d/m/Y H:i') ?? '—' }}</td><td class="text-end text-nowrap tabular-nums">{{ $cashbox->monto_sistema_cierre !== null ? 'S/ '.number_format((float) $cashbox->monto_sistema_cierre, 2) : '—' }}</td><td class="text-end text-nowrap tabular-nums">{{ $cashbox->monto_fisico_declarado !== null ? 'S/ '.number_format((float) $cashbox->monto_fisico_declarado, 2) : '—' }}</td><td><x-ui.badge :variant="$cashbox->estado === 'abierta' ? 'success' : 'neutral'">{{ \App\Support\SchoolLabels::value($cashbox->estado) }}</x-ui.badge></td></tr>@endforeach
                </tbody></table></div></x-ui.table-shell>
            </div>
            <div class="tab-pane fade" id="tabReconciliation" role="tabpanel">
                <x-ui.table-shell><div class="table-responsive records-table-wrap"><table class="table records-table align-middle"><thead><tr><th>Procesado</th><th>Banco</th><th>Archivo</th><th class="text-end">Registros</th><th class="text-end">Conciliados</th><th class="text-end">Observados</th><th class="text-end">Monto conciliado</th><th>Usuario</th></tr></thead><tbody>
                    @foreach($lotes as $batch)<tr><td>{{ $batch->fecha_proceso?->format('d/m/Y H:i') }}</td><td>{{ $batch->banco }}</td><td>{{ $batch->nombre_archivo }}</td><td class="text-end tabular-nums">{{ number_format($batch->total_registros) }}</td><td class="text-end tabular-nums">{{ number_format($batch->registros_conciliados) }}</td><td class="text-end tabular-nums">{{ number_format($batch->registros_observados) }}</td><td class="text-end text-nowrap tabular-nums">S/ {{ number_format((float) $batch->monto_total_conciliado, 2) }}</td><td>{{ $batch->usuario?->name ?? '—' }}</td></tr>@endforeach
                </tbody></table></div></x-ui.table-shell>
                @if($lotes->isEmpty())<x-ui.empty-state title="Aún no hay lotes conciliados" description="La importación bancaria se habilitará en la siguiente iteración de tesorería." icon="fa-solid fa-building-columns" />@endif
            </div>
        </div>
    </section>

    <div class="modal fade" id="expenseModal" tabindex="-1" aria-labelledby="expenseModalTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content record-modal">
        <div class="modal-header record-modal-header"><div><span class="section-kicker">CAJA ACTIVA · {{ $sede?->nombre }}</span><h2 class="modal-title" id="expenseModalTitle">Registrar egreso de proveedor</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <form data-expense-form novalidate><div class="modal-body"><div class="form-grid form-grid-2">
            <label class="form-field"><span>RUC (opcional)</span><input class="form-control" name="ruc_proveedor" maxlength="15"></label>
            <label class="form-field"><span>Razón social *</span><input class="form-control" name="razon_social_proveedor" maxlength="180" required><span class="invalid-feedback"></span></label>
            <label class="form-field form-field-wide"><span>Concepto del egreso *</span><input class="form-control" name="concepto_egreso" maxlength="255" required><span class="invalid-feedback"></span></label>
            <label class="form-field"><span>Documento sustentatorio *</span><select class="form-select" name="tipo_documento_sustento"><option value="factura">Factura</option><option value="boleta">Boleta</option><option value="recibo_honorarios">Recibo por honorarios</option><option value="vale_interno">Vale interno</option></select></label>
            <label class="form-field"><span>Número de documento *</span><input class="form-control" name="numero_documento" maxlength="80" required><span class="invalid-feedback"></span></label>
            <label class="form-field"><span>Monto *</span><div class="input-group"><span class="input-group-text">S/</span><input class="form-control" name="monto" type="number" min="0.01" step="0.01" required></div><span class="invalid-feedback"></span></label>
            <label class="form-field"><span>Fecha del egreso *</span><input class="form-control" name="fecha_egreso" type="date" max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required><span class="invalid-feedback"></span></label>
        </div></div><div class="modal-footer record-modal-footer"><span class="modal-footnote"><i class="fa-solid fa-receipt"></i> El egreso reducirá el efectivo esperado al cerrar la caja.</span><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-primary app-primary-button" data-expense-submit><i class="fa-solid fa-check me-2"></i>Guardar egreso</button></div></form>
    </div></div></div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/ui-treasury-social.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/datatables.net-bs5/2.3.8/css/dataTables.bootstrap5.min.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net/2.3.8/js/dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net-bs5/2.3.8/js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('js/treasury/movements.js') }}" defer></script>
@endpush
