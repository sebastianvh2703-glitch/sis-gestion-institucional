@extends('layouts.app')

@section('title', 'Comprobante de pago')

@section('content')
<div class="portal-page portal-print-page portal-print-receipt">
    <div class="portal-print-toolbar"><a class="btn btn-outline-secondary" href="{{ route('portal.account.index') }}"><i class="fa-solid fa-arrow-left"></i> Volver al estado de cuenta</a><button class="btn btn-primary" type="button" data-print-page><i class="fa-solid fa-print"></i> Imprimir comprobante</button></div>
    <article class="receipt-sheet">
        <header class="receipt-header"><div><span class="report-brand-mark"><i class="fa-solid fa-book-open-reader"></i></span><div><strong>{{ $institution->nombre_comercial }}</strong><small>{{ $institution->razon_social }} · RUC {{ $institution->ruc }}</small></div></div><span class="receipt-type">{{ strtoupper($receipt->tipo_comprobante) }}<strong>{{ $receipt->serie }}-{{ str_pad((string) $receipt->correlativo, 8, '0', STR_PAD_LEFT) }}</strong></span></header>
        <div class="receipt-rule"></div>
        <dl class="receipt-meta"><div><dt>Fecha de pago</dt><dd class="tabular-nums">{{ $payment->fecha_pago?->format('d/m/Y H:i') }}</dd></div><div><dt>Apoderado pagador</dt><dd>{{ $payment->apoderadoPagador?->nombres }} {{ $payment->apoderadoPagador?->apellido_paterno }} {{ $payment->apoderadoPagador?->apellido_materno }}</dd></div><div><dt>Documento</dt><dd class="tabular-nums">{{ $receipt->cliente_tipo_doc }} · {{ $receipt->cliente_num_doc }}</dd></div><div><dt>Medio de pago</dt><dd>{{ \App\Support\SchoolLabels::value($payment->metodo_pago) }}</dd></div></dl>
        <x-ui.table-shell density="compact" class="receipt-table-shell"><div class="table-responsive"><table class="receipt-lines"><thead><tr><th>Concepto</th><th>Estudiante</th><th>Importe</th></tr></thead><tbody>@foreach($payment->detalles as $detail)<tr><td>{{ $detail->cuenta?->descripcion_cuota }}</td><td>{{ trim(($detail->cuenta?->matricula?->estudiante?->nombres ?? '').' '.($detail->cuenta?->matricula?->estudiante?->apellido_paterno ?? '')) }}</td><td class="tabular-nums">S/ {{ number_format((float) $detail->monto_aplicado, 2) }}</td></tr>@endforeach</tbody></table></div></x-ui.table-shell>
        <div class="receipt-totals"><div><span>Op. exonerada</span><strong class="tabular-nums">S/ {{ number_format((float) $receipt->subtotal, 2) }}</strong></div><div><span>IGV</span><strong class="tabular-nums">S/ {{ number_format((float) $receipt->igv, 2) }}</strong></div><div class="receipt-total"><span>Total pagado</span><strong class="tabular-nums">S/ {{ number_format((float) $receipt->total, 2) }}</strong></div></div>
        <footer class="receipt-footer"><span>Documento emitido como constancia de pago.</span><span>{{ config('app.name', 'AulaCore') }} · {{ $payment->numero_operacion_interna }}</span></footer>
    </article>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/portal/portal.js') }}" defer></script>
@endpush
