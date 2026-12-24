@extends('layouts.app')

@section('title', 'Asistencia del portal')

@section('content')
<div class="portal-page">
    <x-ui.page-header title="Asistencia" description="Consulta el registro diario del año escolar activo." eyebrow="PORTAL FAMILIAR · ASISTENCIA" class="portal-heading">
        <x-slot:actions><span class="portal-year-chip"><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ $schoolYear?->nombre ?? 'Sin año activo' }}</span></x-slot:actions>
    </x-ui.page-header>

    <form class="portal-filter-bar" method="GET" action="{{ route('portal.attendance.index') }}" data-submit-on-change>
        @if(count($students) > 1)<label for="portalStudent">Estudiante</label><select class="form-select" id="portalStudent" name="estudiante_id">@foreach($students as $option)<option value="{{ $option['id'] }}" @selected(($student['id'] ?? null) === $option['id'])>{{ $option['nombre'] }} · {{ $option['grado'] }} {{ $option['seccion'] }}</option>@endforeach</select>@elseif($student)<input type="hidden" name="estudiante_id" value="{{ $student['id'] }}">@endif
        <label for="portalMonth">Mes</label><select class="form-select" id="portalMonth" name="mes">@foreach([1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'] as $monthNumber=>$monthName)<option value="{{ $monthNumber }}" @selected($month === $monthNumber)>{{ $monthName }}</option>@endforeach</select>
        <button class="btn btn-outline-primary" type="submit">Aplicar</button>
    </form>

    @if($student)
        <section class="portal-student-banner"><span class="portal-child-avatar">{{ mb_strtoupper(mb_substr($student['nombre'], 0, 1)) }}</span><div><span class="section-kicker">{{ $student['nivel'] ?? 'ESTUDIANTE' }} · {{ $schoolYear?->anio ?? 'AÑO ACTIVO' }}</span><h2>{{ $student['nombre'] }}</h2><p>{{ $student['grado'] ?? 'Grado pendiente' }} · Sección {{ $student['seccion'] ?? '—' }}</p></div></section>
        <section class="portal-kpi-grid portal-attendance-kpis" aria-label="Resumen de asistencia">
            <x-ui.stat-card label="Presentes" :value="number_format($totals['presentes'])" icon="fa-solid fa-circle-check" hint="Asistencia registrada" class="portal-stat-card tabular-nums" />
            <x-ui.stat-card label="Tardanzas" :value="number_format($totals['tardanzas'])" icon="fa-regular fa-clock" hint="Llegadas fuera de hora" class="portal-stat-card tabular-nums" />
            <x-ui.stat-card label="Faltas" :value="number_format($totals['faltas'])" icon="fa-solid fa-circle-xmark" hint="Ausencias del mes" class="portal-stat-card tabular-nums" />
            <x-ui.stat-card label="Justificadas" :value="number_format($totals['justificadas'])" icon="fa-regular fa-circle-check" hint="Con sustento registrado" class="portal-stat-card tabular-nums" />
        </section>
        <section class="portal-section-card"><div class="portal-section-heading"><div><span class="section-kicker">DETALLE MENSUAL</span><h2>Registro diario</h2></div><span class="portal-count">{{ count($attendance) }} registros</span></div>
            @if(count($attendance))<x-ui.table-shell density="compact" class="portal-table-shell"><div class="table-responsive"><table class="table portal-table align-middle mb-0"><thead><tr><th>Fecha</th><th>Curso / control</th><th>Estado</th><th>Observación</th></tr></thead><tbody>@foreach($attendance as $row)@php($statusClass = match($row['estado']){'presente'=>'success','tardanza_justificada'=>'warning','tardanza_injustificada'=>'warning','falta_justificada'=>'info',default=>'danger'})@php($statusLabel = match($row['estado']){'presente'=>'Presente','tardanza_justificada'=>'Tardanza justificada','tardanza_injustificada'=>'Tardanza','falta_justificada'=>'Falta justificada',default=>'Falta'})<tr><td class="tabular-nums">{{ $row['fecha'] }}</td><td>{{ $row['curso'] }}</td><td><x-ui.badge :variant="$statusClass">{{ $statusLabel }}</x-ui.badge></td><td>{{ $row['observacion'] ?: '—' }}</td></tr>@endforeach</tbody></table></div></x-ui.table-shell>@else<div class="portal-empty-inline"><i class="fa-regular fa-calendar"></i><span>No hay registros para el mes seleccionado.</span></div>@endif
        </section>
    @else
        <x-ui.empty-state title="No hay una matrícula en el año activo" description="El detalle de asistencia estará disponible cuando exista una matrícula activa." icon="fa-solid fa-calendar-xmark" class="portal-empty-state" />
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/portal/portal.js') }}" defer></script>
@endpush
