<!doctype html>
<html lang="es" data-bs-theme="light" data-palette="indigo">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $document->serie }}-{{ str_pad((string) $document->correlativo, 8, '0', STR_PAD_LEFT) }} · {{ config('app.name', 'AulaCore') }}</title>
    <link rel="stylesheet" href="{{ asset('css/font-faces.css') }}">
    <link href="{{ asset('vendor/bootstrap/5.3.9/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/6.7.2/css/all.min.css') }}">
    <style>
        body { background:#f2f4f7; padding:28px 14px; }
        .ticket-actions { max-width:760px; margin:0 auto 12px; display:flex; justify-content:flex-end; gap:8px; }
        .print-ticket { max-width:760px; margin:auto; padding:40px; border:1px solid #e5e7eb; border-radius:14px; background:#fff; color:#111827; box-shadow:0 14px 36px rgba(15,23,42,.08); }
        .ticket-header { display:flex; justify-content:space-between; gap:30px; padding-bottom:22px; border-bottom:1px solid #e5e7eb; }
        .ticket-header h1 { font-size:20px; font-weight:800; margin:0 0 8px; }
        .ticket-header p,.ticket-meta { margin:0; color:#64748b; font-size:13px; }
        .ticket-number { text-align:right; }
        .ticket-number strong { display:block; font-size:18px; }
        .ticket-details { margin:24px 0; }
        .ticket-lines th,.ticket-lines td { padding:12px 8px; border-bottom:1px solid #edf0f4; }
        .ticket-totals { max-width:300px; margin:18px 0 0 auto; }
        .ticket-total { display:flex; justify-content:space-between; padding:6px 0; }
        .ticket-total:last-child { margin-top:6px; padding-top:12px; border-top:1px solid #dfe4eb; font-size:18px; font-weight:800; }
        .ticket-foot { margin-top:28px; padding-top:18px; border-top:1px dashed #d8dee8; color:#64748b; font-size:12px; text-align:center; }
        @media print { body { padding:0; background:#fff; } .ticket-actions { display:none; } .print-ticket { max-width:none; border:0; border-radius:0; box-shadow:none; padding:18mm; } }
    </style>
</head>
<body>
    <div class="ticket-actions"><a class="btn btn-outline-secondary" href="{{ route('treasury.movements.index') }}"><i class="fa-solid fa-arrow-left me-2"></i>Volver</a><button class="btn btn-primary" type="button" data-ticket-print><i class="fa-solid fa-print me-2"></i>Imprimir</button></div>
    <main class="print-ticket">
        <header class="ticket-header">
            <div><h1>{{ $institution->nombre_comercial ?: $institution->razon_social }}</h1><p>RUC {{ $institution->ruc }} · {{ $institution->direccion_fiscal }}</p><p>{{ $institution->telefono }} · {{ $institution->email_contacto }}</p></div>
            <div class="ticket-number"><span class="text-uppercase small text-secondary">{{ \App\Support\SchoolLabels::value($document->tipo_comprobante) }}</span><strong>{{ $document->serie }}-{{ str_pad((string) $document->correlativo, 8, '0', STR_PAD_LEFT) }}</strong><span class="badge rounded-pill {{ $document->estado_sunat === 'aceptado' ? 'bg-success-subtle text-success' : ($document->estado_sunat === 'rechazado' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis') }}">{{ \App\Support\SchoolLabels::value($document->estado_sunat) }}</span></div>
        </header>
        @if($document->tipo_comprobante === 'nota_credito')
            <section class="ticket-details">
                <span class="ticket-meta d-block">COMPROBANTE DE REFERENCIA</span>
                <strong>{{ $document->referencia?->serie }}-{{ str_pad((string) ($document->referencia?->correlativo ?? 0), 8, '0', STR_PAD_LEFT) }}</strong>
                <div>Motivo {{ $document->motivo_nota_credito_codigo }} · {{ $document->motivo_nota_credito_descripcion }}</div>
            </section>
        @endif
        <section class="ticket-details row g-3">
            <div class="col-sm-7"><span class="ticket-meta d-block">CLIENTE</span><strong>{{ $document->cliente_nombre_razon }}</strong><div>{{ $document->cliente_tipo_doc }} {{ $document->cliente_num_doc }}</div><div>{{ $document->cliente_direccion }}</div></div>
            <div class="col-sm-5 text-sm-end"><span class="ticket-meta d-block">FECHA DE EMISIÓN</span><strong>{{ $document->created_at?->format('d/m/Y H:i') }}</strong><div>Operación {{ $document->pago?->numero_operacion_interna }}</div><div>Medio: {{ \App\Support\SchoolLabels::value($document->pago?->metodo_pago) }}</div></div>
        </section>
        <table class="table ticket-lines"><thead><tr><th>Descripción</th><th class="text-center">Cant.</th><th class="text-end">Importe</th></tr></thead><tbody>
            @foreach($document->pago?->detalles ?? [] as $detail)<tr><td>{{ $detail->cuenta?->descripcion_cuota }}<small class="d-block text-secondary">{{ $detail->cuenta?->concepto?->nombre }} · {{ trim(($detail->cuenta?->matricula?->estudiante?->nombres ?? '').' '.($detail->cuenta?->matricula?->estudiante?->apellido_paterno ?? '')) }}</small></td><td class="text-center">1</td><td class="text-end">S/ {{ $detail->monto_aplicado }}</td></tr>@endforeach
        </tbody></table>
        <section class="ticket-totals">
            <div class="ticket-total"><span>Op. Exonerada</span><strong>S/ {{ $document->op_exonerada }}</strong></div>
            <div class="ticket-total"><span>Op. Gravada</span><strong>S/ {{ $document->op_gravada }}</strong></div>
            <div class="ticket-total"><span>IGV ({{ config('billing.igv_rate', 18) }}%)</span><strong>S/ {{ $document->igv }}</strong></div>
            <div class="ticket-total"><span>Total</span><strong>S/ {{ $document->total }}</strong></div>
            @if($document->hash_cpe)<div class="ticket-total"><span>Hash CPE</span><strong class="small text-break">{{ $document->hash_cpe }}</strong></div>@endif
        </section>
        <footer class="ticket-foot"><strong>Representación imprimible de registro electrónico.</strong><br>Estado actual: {{ \App\Support\SchoolLabels::value($document->estado_sunat) }}. @if($document->estado_sunat === 'aceptado') Hash CPE: {{ $document->hash_cpe }}. @else Este comprobante aún no registra aceptación tributaria. @endif</footer>
    </main>
    <script src="{{ asset('js/treasury/ticket.js') }}" defer></script>
</body>
</html>
