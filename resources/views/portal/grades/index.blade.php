@extends('layouts.app')

@section('title', 'Notas y libreta')

@section('content')
<div class="portal-page">
    <x-ui.page-header title="Notas y libreta" description="Logros por competencia, período y área curricular." eyebrow="PORTAL FAMILIAR · APRENDIZAJE" class="portal-heading">
        <x-slot:actions>
            @if($reportUrl)<a class="btn btn-primary" href="{{ $reportUrl }}"><i class="fa-regular fa-file-pdf" aria-hidden="true"></i> Ver libreta imprimible</a>@endif
        </x-slot:actions>
    </x-ui.page-header>

    @if(count($students) > 1)
        <form class="portal-filter-bar" method="GET" action="{{ route('portal.grades.index') }}" data-submit-on-change>
            <label for="portalStudent">Estudiante</label>
            <select class="form-select" id="portalStudent" name="estudiante_id">
                @foreach($students as $option)<option value="{{ $option['id'] }}" @selected(($student['id'] ?? null) === $option['id'])>{{ $option['nombre'] }} · {{ $option['grado'] }} {{ $option['seccion'] }}</option>@endforeach
            </select>
            <button class="btn btn-outline-primary" type="submit">Ver información</button>
        </form>
    @endif

    @if($student)
        <section class="portal-student-banner">
            <span class="portal-child-avatar">{{ mb_strtoupper(mb_substr($student['nombre'], 0, 1)) }}</span>
            <div><span class="section-kicker">{{ $student['nivel'] ?? 'ESTUDIANTE' }} · {{ $schoolYear?->anio ?? 'AÑO ACTIVO' }}</span><h2>{{ $student['nombre'] }}</h2><p>{{ $student['grado'] ?? 'Grado no asignado' }} · Sección {{ $student['seccion'] ?? '—' }}</p></div>
            <x-ui.badge variant="success" class="portal-status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Matrícula activa</x-ui.badge>
        </section>
        <div class="portal-scale-legend" aria-label="Escala de calificación EBR"><strong>Escala EBR</strong><span><x-ui.badge variant="success">AD</x-ui.badge> Logro destacado</span><span><x-ui.badge variant="success">A</x-ui.badge> Logro esperado</span><span><x-ui.badge variant="warning">B</x-ui.badge> En proceso</span><span><x-ui.badge variant="danger">C</x-ui.badge> En inicio</span></div>

        @if(count($grades))
            @foreach(collect($grades)->groupBy('area') as $area => $rows)
                <section class="portal-section-card portal-grade-area">
                    <div class="portal-section-heading"><div><span class="section-kicker">ÁREA CURRICULAR</span><h2>{{ $area }}</h2></div><span class="portal-count">{{ $rows->count() }} registros</span></div>
                    <x-ui.table-shell density="compact" class="portal-table-shell"><div class="table-responsive"><table class="table portal-table align-middle mb-0"><thead><tr><th>Competencia</th><th>Período</th><th>Logro</th><th>Conclusión descriptiva</th></tr></thead><tbody>
                        @foreach($rows as $row)
                            @php($gradeVariant = match(strtoupper($row['literal'] ?? '')){'AD', 'A'=>'success','B'=>'warning','C'=>'danger',default=>'neutral'})
                            <tr><td class="portal-competency">{{ $row['competencia'] }}</td><td>{{ $row['periodo'] }}</td><td><x-ui.badge :variant="$gradeVariant" class="grade-chip grade-{{ strtolower($row['literal'] ?? 'na') }} tabular-nums">{{ $row['literal'] ?? ($row['numerico'] ?? '—') }}</x-ui.badge>@if($row['numerico'] !== null)<small class="d-block text-body-secondary mt-1 tabular-nums">{{ $row['numerico'] }} / 20</small>@endif</td><td class="portal-conclusion">{{ $row['conclusion'] ?: 'Sin conclusión descriptiva registrada.' }}</td></tr>
                        @endforeach
                    </tbody></table></div></x-ui.table-shell>
                </section>
            @endforeach
        @else
            <x-ui.empty-state title="Aún no hay calificaciones consolidadas" description="Las notas aparecerán aquí cuando el equipo docente cierre y consolide cada competencia." icon="fa-solid fa-book-open" class="portal-empty-state" />
        @endif

        @if(count($annualGrades))
            <section class="portal-section-card"><div class="portal-section-heading"><div><span class="section-kicker">CIERRE ANUAL</span><h2>Resumen anual por área</h2><p>Resultados publicados para el año escolar seleccionado.</p></div></div><x-ui.table-shell density="compact" class="portal-table-shell"><div class="table-responsive"><table class="table portal-table align-middle mb-0"><thead><tr><th>Área</th><th>Calificación anual</th><th>Acta final</th><th>Estado</th></tr></thead><tbody>@foreach($annualGrades as $row)@php($annualVariant = match(strtoupper($row['literal'] ?? '')){'AD', 'A'=>'success','B'=>'warning','C'=>'danger',default=>'neutral'})<tr><td>{{ $row['area'] }}</td><td><x-ui.badge :variant="$annualVariant" class="grade-chip tabular-nums">{{ $row['literal'] ?? $row['numeric'] ?? '—' }}</x-ui.badge></td><td class="tabular-nums"><strong>{{ $row['final'] }}</strong></td><td>{{ ucfirst($row['status']) }}</td></tr>@endforeach</tbody></table></div></x-ui.table-shell></section>
        @endif
    @else
        <x-ui.empty-state title="No hay una matrícula en el año activo" description="Selecciona un año escolar activo o consulta con la institución." icon="fa-solid fa-user-graduate" class="portal-empty-state" />
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/portal/portal.js') }}" defer></script>
@endpush
