@extends('layouts.app')

@section('title', 'Sedes')

@section('content')
    <x-ui.page-header title="Gestión de sedes" description="Administra los locales, su disponibilidad y sus series de facturación." eyebrow="Institucional · Red educativa">
        <x-slot:actions>
            <button class="btn btn-primary institutional-primary-button" type="button" data-sede-create>
                <i class="fa-solid fa-plus"></i><span>Nueva sede</span>
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    @php
        $sedesActivas = $sedes->where('activo', true)->count();
        $principal = $sedes->firstWhere('es_principal', true);
        $limite = $capacidadSedes['limit'];
    @endphp
    <section class="institutional-stat-grid ui3-stat-grid" aria-label="Resumen de sedes">
        <x-ui.stat-card label="Sedes registradas" :value="$sedes->count()" :hint="$limite !== null ? 'Límite del plan: '.$limite : null" icon="fa-solid fa-school" :value-attributes="['data-sede-used-count' => '', 'data-limit' => $limite ?? '']" />
        <x-ui.stat-card label="Sedes activas" :value="$sedesActivas" icon="fa-solid fa-circle-check" :value-attributes="['data-sede-active-count' => '']" />
        <x-ui.stat-card label="Sede principal" :value="$principal?->nombre ?? 'Sin asignar'" icon="fa-solid fa-location-dot" :value-attributes="['data-sede-principal-name' => '']" />
        <x-ui.stat-card label="Plan vigente" :value="$capacidadSedes['plan'] ?? 'Sin suscripción'" icon="fa-solid fa-cubes-stacked" />
    </section>

    <section class="ui3-module-section">
        <div class="ui3-section-heading"><div><span class="section-kicker">DIRECTORIO</span><h2>Locales de la institución</h2><p>La sede principal no se puede archivar; puedes transferir esa marca desde otra sede.</p></div></div>
        <x-ui.table-shell>
            <div class="table-responsive institutional-table-wrap">
                <table class="table align-middle institutional-table" id="sedesTable" data-resource-base="{{ url('/institucional/sedes') }}" data-sedes-table>
                <thead><tr><th>Código local</th><th>Sede</th><th>Dirección</th><th>Estado</th><th>Personal</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @foreach($sedes as $sede)
                        <tr>
                            <td data-order="{{ $sede->codigo_local }}"><span class="table-code tabular-nums">{{ $sede->codigo_local ?: '—' }}</span></td>
                            <td><div class="table-primary-copy">{{ $sede->nombre }}</div><div class="table-secondary-copy">{{ $sede->institucion?->nombre_comercial ?? 'Institución activa' }}</div></td>
                            <td><div class="table-location-copy">{{ $sede->direccion ?: 'Dirección no registrada' }}</div><div class="table-secondary-copy"><span class="tabular-nums">{{ $sede->ubigeo ?: 'UBIGEO pendiente' }}</span> · <span class="tabular-nums">{{ $sede->telefono ?: 'Sin teléfono' }}</span></div><div class="sunat-series-grid"><span>Boleta <strong class="tabular-nums">{{ $sede->serie_boleta }}</strong></span><span>Factura <strong class="tabular-nums">{{ $sede->serie_factura }}</strong></span><span>NC boleta <strong class="tabular-nums">{{ $sede->serie_nota_credito_boleta }}</strong></span><span>NC factura <strong class="tabular-nums">{{ $sede->serie_nota_credito_factura }}</strong></span></div></td>
                            <td><div class="table-badge-stack">@if($sede->es_principal)<x-ui.badge variant="info">Principal</x-ui.badge>@endif<x-ui.badge :variant="$sede->activo ? 'success' : 'neutral'">{{ $sede->activo ? 'Activa' : 'Inactiva' }}</x-ui.badge></div></td>
                            <td><span class="table-count"><i class="fa-solid fa-users"></i>{{ $sede->personal_count }}</span></td>
                            <td class="text-end"><div class="table-row-actions"><button class="table-action-button" type="button" data-sede-edit="{{ $sede->id }}" aria-label="Editar {{ $sede->nombre }}" title="Editar"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-sede-delete="{{ $sede->id }}" data-sede-name="{{ $sede->nombre }}" @disabled($sede->es_principal) aria-label="Archivar {{ $sede->nombre }}" title="{{ $sede->es_principal ? 'La sede principal no se puede archivar' : 'Archivar sede' }}"><i class="fa-regular fa-trash-can"></i></button></div></td>
                        </tr>
                    @endforeach
                </tbody>
                </table>
            </div>
        </x-ui.table-shell>
        @if($limite !== null)
            <div class="table-plan-footnote" data-sede-plan-hint><i class="fa-solid fa-circle-info"></i> Plan {{ $capacidadSedes['plan'] }}: <span data-sede-remaining>{{ max(0, $limite - $sedes->count()) }}</span> {{ max(0, $limite - $sedes->count()) === 1 ? 'sede disponible' : 'sedes disponibles' }}.</div>
        @endif
    </section>

    <div class="modal fade" id="sedeModal" tabindex="-1" aria-labelledby="sedeModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content institutional-modal">
                <div class="modal-header institutional-modal-header">
                    <div><span class="section-kicker">RED EDUCATIVA</span><h2 class="modal-title" id="sedeModalTitle">Nueva sede</h2><p>Completa la identificación, el contacto y la facturación del local.</p></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form data-sede-form data-resource-base="{{ url('/institucional/sedes') }}" novalidate>
                    @csrf
                    <div class="modal-body institutional-modal-body">
                        <div class="row g-3">
                            <div class="col-12"><div class="form-section-heading"><span class="rounded-circle"><i class="fa-solid fa-school"></i></span><div><strong>Datos generales</strong><small>Identificación y contacto institucional</small></div></div></div>
                            <div class="col-12 col-md-4"><label class="form-label" for="sede_codigo_local">Código local Minedu</label><input class="form-control tabular-nums" id="sede_codigo_local" name="codigo_local" maxlength="10" placeholder="Ej. 1501311" data-error-for="codigo_local"><div class="invalid-feedback"></div></div>
                            <div class="col-12 col-md-8"><label class="form-label" for="sede_nombre">Nombre de la sede <span class="required-mark">*</span></label><input class="form-control" id="sede_nombre" name="nombre" maxlength="150" required data-error-for="nombre"><div class="invalid-feedback"></div></div>
                            <div class="col-12"><label class="form-label" for="sede_direccion">Dirección</label><input class="form-control" id="sede_direccion" name="direccion" maxlength="255" data-error-for="direccion"><div class="invalid-feedback"></div></div>
                            <div class="col-12 col-md-6"><label class="form-label" for="sede_ubigeo">UBIGEO</label><input class="form-control tabular-nums" id="sede_ubigeo" name="ubigeo" inputmode="numeric" maxlength="6" placeholder="6 dígitos" data-error-for="ubigeo"><div class="form-text">Código geográfico de seis dígitos.</div><div class="invalid-feedback"></div></div>
                            <div class="col-12 col-md-6"><label class="form-label" for="sede_telefono">Teléfono</label><input class="form-control tabular-nums" id="sede_telefono" name="telefono" maxlength="30" data-error-for="telefono"><div class="invalid-feedback"></div></div>
                            <div class="col-12"><div class="form-section-heading"><span class="rounded-circle"><i class="fa-solid fa-receipt"></i></span><div><strong>Facturación SUNAT</strong><small>Cada sede mantiene cuatro series propias de cuatro caracteres.</small></div></div></div>
                            <div class="col-12 col-md-6"><label class="form-label" for="sede_serie_boleta">Boleta</label><input class="form-control text-uppercase tabular-nums" id="sede_serie_boleta" name="serie_boleta" value="B001" minlength="4" maxlength="4" pattern="[BF][A-Z0-9]{3}" required data-error-for="serie_boleta"><div class="invalid-feedback"></div></div>
                            <div class="col-12 col-md-6"><label class="form-label" for="sede_serie_factura">Factura</label><input class="form-control text-uppercase tabular-nums" id="sede_serie_factura" name="serie_factura" value="F001" minlength="4" maxlength="4" pattern="[BF][A-Z0-9]{3}" required data-error-for="serie_factura"><div class="invalid-feedback"></div></div>
                            <div class="col-12 col-md-6"><label class="form-label" for="sede_serie_nc_boleta">Nota de crédito de boleta</label><input class="form-control text-uppercase tabular-nums" id="sede_serie_nc_boleta" name="serie_nota_credito_boleta" value="BC01" minlength="4" maxlength="4" pattern="BC[A-Z0-9]{2}" required data-error-for="serie_nota_credito_boleta"><div class="invalid-feedback"></div></div>
                            <div class="col-12 col-md-6"><label class="form-label" for="sede_serie_nc_factura">Nota de crédito de factura</label><input class="form-control text-uppercase tabular-nums" id="sede_serie_nc_factura" name="serie_nota_credito_factura" value="FC01" minlength="4" maxlength="4" pattern="FC[A-Z0-9]{2}" required data-error-for="serie_nota_credito_factura"><div class="invalid-feedback"></div></div>
                            <div class="col-12"><div class="institutional-toggle-row"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" name="es_principal" value="1" data-sede-principal><span class="form-check-label">Sede principal</span></label><small>Solo puede haber una sede principal activa; al marcar otra, la anterior se desmarca.</small></div><input type="hidden" name="es_principal" value="0" data-principal-hidden></div>
                            <div class="col-12"><div class="institutional-toggle-row"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" name="activo" value="1" checked data-sede-active><span class="form-check-label">Sede activa</span></label><small>Las sedes inactivas no aparecen en el selector de contexto.</small></div><input type="hidden" name="activo" value="0" data-active-hidden></div>
                        </div>
                    </div>
                    <div class="modal-footer institutional-modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary institutional-save-button" type="submit" data-submit-label="Guardar sede"><i class="fa-solid fa-check"></i><span>Guardar sede</span></button></div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables.net-bs5/2.3.8/css/dataTables.bootstrap5.min.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}" defer></script>
    <script src="{{ asset('vendor/datatables.net/2.3.8/js/dataTables.min.js') }}" defer></script>
    <script src="{{ asset('vendor/datatables.net-bs5/2.3.8/js/dataTables.bootstrap5.min.js') }}" defer></script>
    <script src="{{ asset('js/institutional/sedes.js') }}" defer></script>
@endpush
