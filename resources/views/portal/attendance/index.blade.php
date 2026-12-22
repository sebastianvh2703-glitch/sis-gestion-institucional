@extends('layouts.app')

@section('title', 'Asistencia del portal')

@section('content')
<div class="portal-page">
    <div class="portal-heading"><div><div class="eyebrow"><span class="eyebrow-line"></span> PORTAL FAMILIAR <span class="eyebrow-dot">·</span> ASISTENCIA</div><h1>Asistencia</h1><p class="heading-subtitle">Consulta el registro diario del año escolar activo.</p></div><span class="portal-year-chip"><i class="fa-regular fa-calendar"></i> {{ $schoolYear?->nombre ?? 'Sin año activo' }}</span></div>

    <form class="portal-filter-bar" method="GET" action="{{ route('portal.attendance.index') }}" data-submit-on-change>
        @if(count($students) > 1)<label for="portalStudent">Estudiante</label><select class="form-select" id="portalStudent" name="estudiante_id">@foreach($students as $option)<option value="{{ $option['id'] }}" @selected(($student['id'] ?? null) === $option['id'])>{{ $option['nombre'] }} · {{ $option['grado'] }} {{ $option['seccion'] }}</option>@endforeach</select>@elseif($student)<input type="hidden" name="estudiante_id" value="{{ $student['id'] }}">@endif
        <label for="portalMonth">Mes</label><select class="form-select" id="portalMonth" name="mes">@foreach([1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'] as $monthNumber=>$monthName)<option value="{{ $monthNumber }}" @selected($month === $monthNumber)>{{ $monthName }}</option>@endforeach</select>
        <button class="btn btn-outline-primary" type="submit">Aplicar</button>
    </form>

    @if($student)
        <section class="portal-student-banner"><span class="portal-child-avatar">{{ mb_strtoupper(mb_substr($student['nombre'], 0, 1)) }}</span><div><span class="section-kicker">{{ $student['nivel'] ?? 'ESTUDIANTE' }} · {{ $schoolYear?->anio ?? 'AÑO ACTIVO' }}</span><h2>{{ $student['nombre'] }}</h2><p>{{ $student['grado'] ?? 'Grado pendiente' }} · Sección {{ $student['seccion'] ?? '—' }}</p></div></section>
        <section class="portal-kpi-grid portal-attendance-kpis" aria-label="Resumen de asistencia"><article class="portal-kpi-card"><span class="portal-kpi-icon"><i class="fa-solid fa-circle-check"></i></span><strong>{{ $totals['presentes'] }}</strong><span>Presentes</span></article><article class="portal-kpi-card"><span class="portal-kpi-icon"><i class="fa-regular fa-clock"></i></span><strong>{{ $totals['tardanzas'] }}</strong><span>Tardanzas</span></article><article class="portal-kpi-card"><span class="portal-kpi-icon"><i class="fa-solid fa-circle-xmark"></i></span><strong>{{ $totals['faltas'] }}</strong><span>Faltas</span></article><article class="portal-kpi-card"><span class="portal-kpi-icon"><i class="fa-regular fa-circle-check"></i></span><strong>{{ $totals['justificadas'] }}</strong><span>Justificadas</span></article></section>
        <section class="portal-section-card"><div class="portal-section-heading"><div><span class="section-kicker">DETALLE MENSUAL</span><h2>Registro diario</h2></div><span class="portal-count">{{ count($attendance) }} registros</span></div>
            @if(count($attendance))<div class="table-responsive"><table class="table portal-table align-middle mb-0"><thead><tr><th>Fecha</th><th>Curso / control</th><th>Estado</th><th>Observación</th></tr></thead><tbody>@foreach($attendance as $row)@php($statusClass = match($row['estado']){'presente'=>'success','tardanza_justificada'=>'warning','tardanza_injustificada'=>'warning','falta_justificada'=>'info',default=>'danger'})@php($statusLabel = match($row['estado']){'presente'=>'Presente','tardanza_justificada'=>'Tardanza justificada','tardanza_injustificada'=>'Tardanza','falta_justificada'=>'Falta justificada',default=>'Falta'})<tr><td>{{ $row['fecha'] }}</td><td>{{ $row['curso'] }}</td><td><span class="badge text-bg-{{ $statusClass }}">{{ $statusLabel }}</span></td><td>{{ $row['observacion'] ?: '—' }}</td></tr>@endforeach</tbody></table></div>@else<div class="portal-empty-inline"><i class="fa-regular fa-calendar"></i><span>No hay registros para el mes seleccionado.</span></div>@endif
        </section>
    @else
        <div class="portal-empty-state"><span><i class="fa-solid fa-calendar-xmark"></i></span><strong>No hay una matrícula en el año activo</strong><p>El detalle de asistencia estará disponible cuando exista una matrícula activa.</p></div>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/portal/portal.js') }}" defer></script>
@endpush
