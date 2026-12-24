@extends('layouts.app')

@section('title', 'Estado de cuenta familiar')

@section('content')
<div class="portal-page">
    <x-ui.page-header title="Estado de cuenta" description="Consulta cuotas, pagos y comprobantes de estudiantes vinculados a tu familia." eyebrow="PORTAL FAMILIAR · TESORERÍA" class="portal-heading">
        <x-slot:actions><span class="portal-year-chip"><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ $schoolYear?->nombre ?? 'Sin año activo' }}</span></x-slot:actions>
    </x-ui.page-header>

    @if(count($students) > 1)
        <form class="portal-filter-bar" method="GET" action="{{ route('portal.account.index') }}" data-submit-on-change><label for="portalStudent">Estudiante</label><select class="form-select" id="portalStudent" name="estudiante_id">@foreach($students as $option)<option value="{{ $option['id'] }}" @selected(($student['id'] ?? null) === $option['id'])>{{ $option['nombre'] }} · {{ $option['grado'] }} {{ $option['seccion'] }}</option>@endforeach</select><button class="btn btn-outline-primary" type="submit">Ver cuenta</button></form>
    @endif

    @if($student)
        <section class="portal-student-banner"><span class="portal-child-avatar">{{ mb_strtoupper(mb_substr($student['nombre'], 0, 1)) }}</span><div><span class="section-kicker">CUENTA FAMILIAR · {{ $schoolYear?->anio }}</span><h2>{{ $student['nombre'] }}</h2><p>{{ $student['grado'] ?? 'Grado pendiente' }} · Sección {{ $student['seccion'] ?? '—' }}</p></div><x-ui.badge variant="info" class="portal-finance-private"><i class="fa-solid fa-lock" aria-hidden="true"></i> Visible solo para apoderados</x-ui.badge></section>

        @php($balance = collect($charges)->sum(fn ($charge) => (float) $charge['saldo_pendiente']))
        @php($overdue = collect($charges)->filter(fn ($charge) => (float) $charge['saldo_pendiente'] > 0 && in_array($charge['estado'], ['vencido', 'pendiente', 'pagado_parcial'], true))->count())
        <section class="portal-kpi-grid">
            <x-ui.stat-card label="Cuotas emitidas" :value="number_format(count($charges))" icon="fa-solid fa-file-invoice-dollar" hint="Año escolar seleccionado" class="portal-stat-card tabular-nums" />
            <x-ui.stat-card label="Cuotas con saldo pendiente" :value="number_format($overdue)" icon="fa-solid fa-hourglass-half" hint="Importes por regularizar" class="portal-stat-card tabular-nums" />
            <x-ui.stat-card label="Saldo del estudiante" :value="'S/ '.number_format($balance, 2)" icon="fa-solid fa-wallet" hint="Importe pendiente total" class="portal-stat-card tabular-nums" />
        </section>

        <section class="portal-section-card"><div class="portal-section-heading"><div><span class="section-kicker">CUOTAS DEL AÑO</span><h2>Detalle de cuenta</h2></div><span class="portal-count">Importes privados</span></div>
            @if(count($charges))<x-ui.table-shell density="compact" class="portal-table-shell"><div class="table-responsive"><table class="table portal-table align-middle mb-0"><thead><tr><th>Concepto</th><th>Vencimiento</th><th class="text-end">Total</th><th class="text-end">Saldo</th><th>Estado</th></tr></thead><tbody>@foreach($charges as $charge)@php($chargeState = match($charge['estado']){'pagado'=>'success','pagado_parcial'=>'warning','vencido'=>'danger','anulado'=>'neutral',default=>'info'})<tr><td class="portal-competency">{{ $charge['concepto'] }}</td><td class="tabular-nums">{{ $charge['fecha_vencimiento'] }}</td><td class="text-end text-nowrap tabular-nums">S/ {{ number_format((float) $charge['monto_total'], 2) }}</td><td class="text-end text-nowrap tabular-nums"><strong>S/ {{ number_format((float) $charge['saldo_pendiente'], 2) }}</strong></td><td><x-ui.badge :variant="$chargeState">{{ \App\Support\SchoolLabels::value($charge['estado']) }}</x-ui.badge></td></tr>@endforeach</tbody></table></div></x-ui.table-shell>@else<div class="portal-empty-inline"><i class="fa-regular fa-circle-check"></i><span>No hay cuotas emitidas para esta matrícula.</span></div>@endif
        </section>

        <section class="portal-section-card"><div class="portal-section-heading"><div><span class="section-kicker">HISTORIAL</span><h2>Pagos y comprobantes</h2></div><span class="portal-count">{{ count($receipts) }} pagos</span></div>
            @if(count($receipts))<x-ui.table-shell density="compact" class="portal-table-shell"><div class="table-responsive"><table class="table portal-table align-middle mb-0"><thead><tr><th>Fecha</th><th>Comprobante</th><th>Aplicado a este estudiante</th><th>Estado</th><th></th></tr></thead><tbody>@foreach($receipts as $receipt)<tr><td class="tabular-nums">{{ $receipt['fecha'] }}</td><td class="tabular-nums">{{ $receipt['numero'] }}</td><td class="tabular-nums">S/ {{ number_format((float) $receipt['monto_aplicado'], 2) }}</td><td><x-ui.badge :variant="$receipt['estado'] === 'procesado' ? 'success' : 'neutral'">{{ ucfirst($receipt['estado']) }}</x-ui.badge></td><td>@if($receipt['ticket_url'])<a class="btn btn-sm btn-outline-primary" href="{{ $receipt['ticket_url'] }}"><i class="fa-solid fa-print" aria-hidden="true"></i> Ticket</a>@else<span class="text-body-secondary small" title="El recibo contiene cargos que no están vinculados a tu familia">Ticket no disponible</span>@endif</td></tr>@endforeach</tbody></table></div></x-ui.table-shell>@else<div class="portal-empty-inline"><i class="fa-regular fa-credit-card"></i><span>Aún no hay pagos registrados para esta matrícula.</span></div>@endif
        </section>
    @else
        <x-ui.empty-state title="No hay una matrícula activa para consultar" description="El estado de cuenta se mostrará cuando haya una matrícula en el año escolar activo." icon="fa-solid fa-user-group" class="portal-empty-state" />
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/portal/portal.js') }}" defer></script>
@endpush
