@extends('layouts.app')

@section('title', 'Estado de cuenta familiar')

@section('content')
<div class="portal-page">
    <div class="portal-heading"><div><div class="eyebrow"><span class="eyebrow-line"></span> PORTAL FAMILIAR <span class="eyebrow-dot">·</span> TESORERÍA</div><h1>Estado de cuenta</h1><p class="heading-subtitle">Consulta cuotas, pagos y comprobantes de estudiantes vinculados a tu familia.</p></div><span class="portal-year-chip"><i class="fa-regular fa-calendar"></i> {{ $schoolYear?->nombre ?? 'Sin año activo' }}</span></div>

    @if(count($students) > 1)
        <form class="portal-filter-bar" method="GET" action="{{ route('portal.account.index') }}" data-submit-on-change><label for="portalStudent">Estudiante</label><select class="form-select" id="portalStudent" name="estudiante_id">@foreach($students as $option)<option value="{{ $option['id'] }}" @selected(($student['id'] ?? null) === $option['id'])>{{ $option['nombre'] }} · {{ $option['grado'] }} {{ $option['seccion'] }}</option>@endforeach</select><button class="btn btn-outline-primary" type="submit">Ver cuenta</button></form>
    @endif

    @if($student)
        <section class="portal-student-banner"><span class="portal-child-avatar">{{ mb_strtoupper(mb_substr($student['nombre'], 0, 1)) }}</span><div><span class="section-kicker">CUENTA FAMILIAR · {{ $schoolYear?->anio }}</span><h2>{{ $student['nombre'] }}</h2><p>{{ $student['grado'] ?? 'Grado pendiente' }} · Sección {{ $student['seccion'] ?? '—' }}</p></div><span class="portal-finance-private"><i class="fa-solid fa-lock"></i> Visible solo para apoderados</span></section>

        @php($balance = collect($charges)->sum(fn ($charge) => (float) $charge['saldo_pendiente']))
        @php($overdue = collect($charges)->filter(fn ($charge) => (float) $charge['saldo_pendiente'] > 0 && in_array($charge['estado'], ['vencido', 'pendiente', 'pagado_parcial'], true))->count())
        <section class="portal-kpi-grid"><article class="portal-kpi-card"><span class="portal-kpi-icon"><i class="fa-solid fa-file-invoice-dollar"></i></span><strong>{{ count($charges) }}</strong><span>Cuotas emitidas</span></article><article class="portal-kpi-card"><span class="portal-kpi-icon"><i class="fa-solid fa-hourglass-half"></i></span><strong>{{ $overdue }}</strong><span>Cuotas con saldo pendiente</span></article><article class="portal-kpi-card"><span class="portal-kpi-icon"><i class="fa-solid fa-wallet"></i></span><strong>S/ {{ number_format($balance, 2) }}</strong><span>Saldo del estudiante</span></article></section>

        <section class="portal-section-card"><div class="portal-section-heading"><div><span class="section-kicker">CUOTAS DEL AÑO</span><h2>Detalle de cuenta</h2></div><span class="portal-count">Importes privados</span></div>
            @if(count($charges))<div class="table-responsive"><table class="table portal-table align-middle mb-0"><thead><tr><th>Concepto</th><th>Vencimiento</th><th class="text-end">Total</th><th class="text-end">Saldo</th><th>Estado</th></tr></thead><tbody>@foreach($charges as $charge)@php($chargeState = match($charge['estado']){'pagado'=>'success','pagado_parcial'=>'warning','vencido'=>'danger','anulado'=>'secondary',default=>'info'})<tr><td class="portal-competency">{{ $charge['concepto'] }}</td><td>{{ $charge['fecha_vencimiento'] }}</td><td class="text-end text-nowrap tabular-nums">S/ {{ number_format((float) $charge['monto_total'], 2) }}</td><td class="text-end text-nowrap tabular-nums"><strong>S/ {{ number_format((float) $charge['saldo_pendiente'], 2) }}</strong></td><td><span class="badge text-bg-{{ $chargeState }}">{{ \App\Support\SchoolLabels::value($charge['estado']) }}</span></td></tr>@endforeach</tbody></table></div>@else<div class="portal-empty-inline"><i class="fa-regular fa-circle-check"></i><span>No hay cuotas emitidas para esta matrícula.</span></div>@endif
        </section>

        <section class="portal-section-card"><div class="portal-section-heading"><div><span class="section-kicker">HISTORIAL</span><h2>Pagos y comprobantes</h2></div><span class="portal-count">{{ count($receipts) }} pagos</span></div>
            @if(count($receipts))<div class="table-responsive"><table class="table portal-table align-middle mb-0"><thead><tr><th>Fecha</th><th>Comprobante</th><th>Aplicado a este estudiante</th><th>Estado</th><th></th></tr></thead><tbody>@foreach($receipts as $receipt)<tr><td>{{ $receipt['fecha'] }}</td><td>{{ $receipt['numero'] }}</td><td>S/ {{ number_format((float) $receipt['monto_aplicado'], 2) }}</td><td><span class="badge text-bg-{{ $receipt['estado'] === 'procesado' ? 'success' : 'secondary' }}">{{ ucfirst($receipt['estado']) }}</span></td><td>@if($receipt['ticket_url'])<a class="btn btn-sm btn-outline-primary" href="{{ $receipt['ticket_url'] }}"><i class="fa-solid fa-print"></i> Ticket</a>@else<span class="text-body-secondary small" title="El recibo contiene cargos que no están vinculados a tu familia">Ticket no disponible</span>@endif</td></tr>@endforeach</tbody></table></div>@else<div class="portal-empty-inline"><i class="fa-regular fa-credit-card"></i><span>Aún no hay pagos registrados para esta matrícula.</span></div>@endif
        </section>
    @else
        <div class="portal-empty-state"><span><i class="fa-solid fa-user-group"></i></span><strong>No hay una matrícula activa para consultar</strong><p>El estado de cuenta se mostrará cuando haya una matrícula en el año escolar activo.</p></div>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/portal/portal.js') }}" defer></script>
@endpush
