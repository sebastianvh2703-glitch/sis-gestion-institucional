@extends('layouts.app')

@section('title', 'Conceptos y cuotas')

@section('content')
    <div class="module-heading treasury-heading">
        <div>
            <div class="eyebrow"><span class="eyebrow-line"></span> ADMINISTRATIVA <span class="eyebrow-dot">·</span> TESORERÍA</div>
            <h1>Conceptos <span class="heading-ampersand">y cuotas</span></h1>
            <p>Define los cobros institucionales y emite cronogramas por sección o grado.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-outline-primary" type="button" data-open-generation><i class="fa-solid fa-layer-group me-2"></i>Generar cuotas</button>
            <button class="btn btn-primary app-primary-button" type="button" data-open-concept><i class="fa-solid fa-plus me-2"></i>Nuevo concepto</button>
        </div>
    </div>

    <section class="module-summary-strip treasury-summary-strip">
        <div><span class="summary-symbol summary-indigo"><i class="fa-solid fa-list-check"></i></span><span><small>CONCEPTOS</small><strong>{{ number_format($concepts->count()) }}</strong></span></div>
        <div><span class="summary-symbol summary-green"><i class="fa-solid fa-circle-check"></i></span><span><small>ACTIVOS</small><strong>{{ number_format($concepts->where('activo', true)->count()) }}</strong></span></div>
        <div><span class="summary-symbol summary-gold"><i class="fa-solid fa-file-invoice"></i></span><span><small>CUOTAS EMITIDAS</small><strong>{{ number_format($concepts->sum('cuentas_count')) }}</strong></span></div>
        <div class="summary-context"><i class="fa-solid fa-location-dot"></i> {{ $sede?->nombre ?? 'Sede activa' }} · {{ $current_year }}</div>
    </section>

    <section class="records-panel treasury-records-panel">
        <div class="records-toolbar"><div><span class="section-kicker">CATÁLOGO INSTITUCIONAL</span><h2>Conceptos de cobro</h2></div><span class="records-count">{{ $concepts->count() }} conceptos</span></div>
        <div class="table-responsive records-table-wrap">
            <table class="table records-table align-middle" id="treasuryConceptsTable">
                <thead><tr><th>Código</th><th>Concepto</th><th>Tipo</th><th>IGV</th><th class="text-end">Monto base</th><th class="text-end">Mora diaria</th><th class="text-end">Cuotas</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @foreach($concepts as $concept)
                        <tr>
                            <td><span class="cell-code">{{ $concept->codigo_interno }}</span></td>
                            <td><span class="cell-primary">{{ $concept->nombre }}</span><small class="cell-muted">{{ $concept->afecto_mora ? 'Afecto a mora' : 'Sin mora' }}</small></td>
                            <td><span class="soft-type-badge">{{ \App\Support\SchoolLabels::value($concept->tipo) }}</span></td>
                            <td><span class="soft-type-badge">{{ $concept->tipo_afectacion_igv === '10' ? 'Gravado · 18%' : 'Exonerado' }}</span></td>
                            <td class="text-end text-nowrap tabular-nums"><strong>S/ {{ number_format((float) $concept->monto_base, 2) }}</strong></td>
                            <td class="text-end text-nowrap tabular-nums">S/ {{ number_format((float) $concept->mora_diaria, 2) }}</td>
                            <td class="text-end tabular-nums">{{ number_format($concept->cuentas_count) }}</td>
                            <td><span class="badge rounded-pill {{ $concept->activo ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $concept->activo ? 'Activo' : 'Inactivo' }}</span></td>
                            <td class="text-end"><div class="row-actions"><button class="table-action" type="button" title="Editar concepto" data-edit-concept data-concept="{{ json_encode($concept->only(['id','codigo_interno','nombre','tipo','tipo_afectacion_igv','monto_base','afecto_mora','mora_diaria','codigo_producto_sunat','activo']), JSON_HEX_APOS | JSON_HEX_QUOT) }}"><i class="fa-solid fa-pen"></i></button>@if($concept->activo)<button class="table-action danger-action" type="button" title="Desactivar concepto" data-deactivate-concept data-endpoint="{{ $conceptsUrl }}/{{ $concept->id }}"><i class="fa-solid fa-ban"></i></button>@endif</div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="modal fade" id="conceptModal" tabindex="-1" aria-labelledby="conceptModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content record-modal">
            <div class="modal-header record-modal-header"><div><span class="section-kicker">CATÁLOGO DE TESORERÍA</span><h2 class="modal-title" id="conceptModalTitle">Nuevo concepto</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <form data-concept-form data-resource-base="{{ $conceptsUrl }}" novalidate>
                <input type="hidden" name="id">
                <div class="modal-body"><div class="form-grid form-grid-2">
                    <label class="form-field"><span>Código interno *</span><input class="form-control" name="codigo_interno" maxlength="40" required><span class="invalid-feedback"></span></label>
                    <label class="form-field"><span>Tipo *</span><select class="form-select" name="tipo" required><option value="">Selecciona tipo</option><option value="matricula">Matrícula</option><option value="pension">Pensión</option><option value="materiales">Materiales</option><option value="tramite">Trámite</option><option value="otro">Otro</option></select><span class="invalid-feedback"></span></label>
                    <label class="form-field form-field-wide"><span>Nombre del concepto *</span><input class="form-control" name="nombre" maxlength="180" required><span class="invalid-feedback"></span></label>
                    <label class="form-field"><span>Afectación IGV *</span><select class="form-select" name="tipo_afectacion_igv" required><option value="20">Exonerado · Catálogo 07 (20)</option><option value="10">Gravado · 18% · Catálogo 07 (10)</option></select><span class="invalid-feedback"></span></label>
                    <label class="form-field"><span>Monto base *</span><div class="input-group"><span class="input-group-text">S/</span><input class="form-control" name="monto_base" type="number" min="0.01" step="0.01" required></div><span class="invalid-feedback"></span></label>
                    <label class="form-field"><span>Mora diaria *</span><div class="input-group"><span class="input-group-text">S/</span><input class="form-control" name="mora_diaria" type="number" min="0" step="0.01" value="0.00" required></div><span class="invalid-feedback"></span></label>
                    <label class="form-field"><span>Código de producto SUNAT</span><input class="form-control" name="codigo_producto_sunat" maxlength="30"><span class="invalid-feedback"></span></label>
                    <div class="form-check form-switch treasury-switch"><input class="form-check-input" type="checkbox" name="afecto_mora" value="1" checked><label class="form-check-label">Aplicar mora diaria después del vencimiento</label></div>
                    <input type="hidden" name="activo" value="1">
                </div></div>
                <div class="modal-footer record-modal-footer"><span class="modal-footnote"><i class="fa-solid fa-shield-halved"></i> Las cuotas emitidas conservan su concepto original.</span><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary app-primary-button" type="submit" data-concept-submit><i class="fa-solid fa-check me-2"></i>Guardar concepto</button></div>
            </form>
        </div></div>
    </div>

    <div class="modal fade" id="feeGenerationModal" tabindex="-1" aria-labelledby="feeGenerationTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content record-modal">
            <div class="modal-header record-modal-header"><div><span class="section-kicker">EMISIÓN MASIVA · {{ $current_year }}</span><h2 class="modal-title" id="feeGenerationTitle">Generar cronograma de cuotas</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <form data-fee-form data-endpoint="{{ $generateUrl }}" novalidate><div class="modal-body"><div class="form-grid form-grid-2">
                <label class="form-field form-field-wide"><span>Concepto activo *</span><select class="form-select" name="concepto_id" required><option value="">Selecciona concepto</option>@foreach($concepts->where('activo', true) as $concept)<option value="{{ $concept->id }}">{{ $concept->nombre }} · S/ {{ $concept->monto_base }}</option>@endforeach</select><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Sección (elige una opción)</span><select class="form-select" name="seccion_id"><option value="">Todas de un grado</option>@foreach($sections as $section)<option value="{{ $section->id }}">{{ $section->grado?->nivel?->nombre }} · {{ $section->grado?->nombre }} · {{ $section->nombre }}</option>@endforeach</select><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Grado</span><select class="form-select" name="grado_id"><option value="">Selecciona grado</option>@foreach($sections->pluck('grado')->unique('id')->filter() as $grade)<option value="{{ $grade->id }}">{{ $grade->nivel?->nombre }} · {{ $grade->nombre }}</option>@endforeach</select><span class="invalid-feedback"></span></label>
                <label class="form-field form-field-wide"><span>Descripción de cuota *</span><input class="form-control" name="descripcion_cuota" maxlength="180" placeholder="Ej. Pensión Mayo 2026" required><small class="form-hint">Evita emisiones duplicadas usando una descripción única por concepto.</small><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Fecha de emisión *</span><input class="form-control" type="date" name="fecha_emision" required><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Fecha de vencimiento *</span><input class="form-control" type="date" name="fecha_vencimiento" required><span class="invalid-feedback"></span></label>
            </div></div><div class="modal-footer record-modal-footer"><span class="modal-footnote"><i class="fa-solid fa-circle-info"></i> Solo se generan cuotas para matrículas activas.</span><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary app-primary-button" type="submit" data-fee-submit><i class="fa-solid fa-layer-group me-2"></i>Emitir cuotas</button></div></form>
        </div></div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables.net-bs5/2.3.8/css/dataTables.bootstrap5.min.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net/2.3.8/js/dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net-bs5/2.3.8/js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('js/treasury/concepts.js') }}" defer></script>
@endpush
