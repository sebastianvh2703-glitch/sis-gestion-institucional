@extends('layouts.app')

@section('title', 'Auditoría del sistema')

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables.net-bs5/2.3.8/css/dataTables.bootstrap5.min.css') }}">
@endpush

@section('content')
    <div class="module-heading saas-heading">
        <div><div class="eyebrow"><span class="eyebrow-line"></span> CONTROL <span class="eyebrow-dot">·</span> TRAZABILIDAD</div><h1>Auditoría <span class="heading-ampersand">del sistema</span></h1><p>{{ $global ? 'Registro global de cambios en la plataforma SaaS.' : 'Registro de operaciones críticas de tu institución.' }}</p></div>
        <span class="audit-retention-note"><i class="fa-solid fa-shield-halved"></i> Registro de solo consulta · Máximo 500 eventos por filtro</span>
    </div>

    <section class="module-panel audit-panel">
        <form class="audit-filter-grid" method="GET" action="{{ route('institutional.audit.index') }}">
            <label class="form-field"><span>Acción</span><input class="form-control" name="accion" value="{{ $filters['accion'] ?? '' }}" placeholder="CIERRE_PERIODO"></label>
            <label class="form-field"><span>Tabla afectada</span><input class="form-control" name="tabla_afectada" value="{{ $filters['tabla_afectada'] ?? '' }}" placeholder="anios_escolares"></label>
            <label class="form-field"><span>Usuario</span><select class="form-select" name="user_id"><option value="">Todos</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            @if($global)<label class="form-field"><span>Institución</span><select class="form-select" name="institucion_id"><option value="">Todas</option>@foreach($institutions as $option)<option value="{{ $option->id }}" @selected((string) ($filters['institucion_id'] ?? '') === (string) $option->id)>{{ $option->nombre_comercial ?: $option->razon_social }}</option>@endforeach</select></label>@endif
            <label class="form-field"><span>Desde</span><input class="form-control" type="date" name="fecha_desde" value="{{ $filters['fecha_desde'] ?? '' }}"></label>
            <label class="form-field"><span>Hasta</span><input class="form-control" type="date" name="fecha_hasta" value="{{ $filters['fecha_hasta'] ?? '' }}"></label>
            <div class="audit-filter-actions"><button class="btn btn-primary app-primary-button" type="submit"><i class="fa-solid fa-filter me-2"></i>Aplicar filtros</button><a class="btn btn-light" href="{{ route('institutional.audit.index') }}">Limpiar</a></div>
        </form>

        <div class="table-responsive audit-table-wrap">
            <table class="table align-middle" id="auditTable" data-date-column="{{ $global ? 1 : 0 }}">
                <thead><tr>@if($global)<th>Institución</th>@endif<th>Fecha</th><th>Acción</th><th>Registro afectado</th><th>Usuario</th><th>Detalle</th></tr></thead>
                <tbody>
                    @foreach($events as $event)
                        <tr>
                            @if($global)<td>{{ $event['institucion'] }}</td>@endif
                            <td data-order="{{ $event['created_at'] }}">{{ \Illuminate\Support\Carbon::parse($event['created_at'])->format('d/m/Y H:i:s') }}</td>
                            <td data-search="{{ $event['accion'] }}"><span class="audit-action-tag" title="{{ $event['accion'] }}">{{ \App\Support\SchoolLabels::action($event['accion']) }}</span></td>
                            <td data-search="{{ $event['tabla_afectada'] }} #{{ $event['registro_id'] }}"><span class="cell-primary">{{ \App\Support\SchoolLabels::table($event['tabla_afectada']) }}</span><small class="cell-muted">Registro #{{ $event['registro_id'] }}</small></td>
                            <td>{{ $event['usuario'] }}</td>
                            <td><button class="btn btn-sm btn-light" type="button" data-audit-detail data-id="{{ $event['id'] }}"><i class="fa-regular fa-eye me-1"></i>Comparar</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="modal fade" id="auditDetailModal" tabindex="-1" aria-labelledby="auditDetailTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content record-modal">
            <div class="modal-header record-modal-header"><div><span class="section-kicker">TRAZA INMUTABLE</span><h2 class="modal-title" id="auditDetailTitle">Comparación del evento</h2><p data-audit-meta class="mb-0"></p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body"><div class="audit-diff-grid"><section><h3>Valores anteriores</h3><pre data-audit-before></pre></section><section><h3>Valores nuevos</h3><pre data-audit-after></pre></section></div><p class="audit-agent-line" data-audit-agent></p></div>
        </div></div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net/2.3.8/js/dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net-bs5/2.3.8/js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('js/audit/audit.js') }}" defer></script>
@endpush
