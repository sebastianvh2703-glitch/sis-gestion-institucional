@extends('layouts.app')

@section('title', 'Notas y libreta')

@section('content')
<div class="portal-page">
    <div class="portal-heading">
        <div><div class="eyebrow"><span class="eyebrow-line"></span> PORTAL FAMILIAR <span class="eyebrow-dot">·</span> APRENDIZAJE</div><h1>Notas y libreta</h1><p class="heading-subtitle">Logros por competencia, período y área curricular.</p></div>
        @if($reportUrl)<a class="btn btn-primary" href="{{ $reportUrl }}"><i class="fa-regular fa-file-pdf"></i> Ver libreta imprimible</a>@endif
    </div>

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
            <span class="portal-status"><i class="fa-solid fa-circle-check"></i> Matrícula activa</span>
        </section>
        <div class="portal-scale-legend" aria-label="Escala de calificación EBR"><strong>Escala EBR</strong><span><b>AD</b> Logro destacado</span><span><b>A</b> Logro esperado</span><span><b>B</b> En proceso</span><span><b>C</b> En inicio</span></div>

        @if(count($grades))
            @foreach(collect($grades)->groupBy('area') as $area => $rows)
                <section class="portal-section-card portal-grade-area">
                    <div class="portal-section-heading"><div><span class="section-kicker">ÁREA CURRICULAR</span><h2>{{ $area }}</h2></div><span class="portal-count">{{ $rows->count() }} registros</span></div>
                    <div class="table-responsive"><table class="table portal-table align-middle mb-0"><thead><tr><th>Competencia</th><th>Período</th><th>Logro</th><th>Conclusión descriptiva</th></tr></thead><tbody>
                        @foreach($rows as $row)
                            <tr><td class="portal-competency">{{ $row['competencia'] }}</td><td>{{ $row['periodo'] }}</td><td><span class="grade-chip grade-{{ strtolower($row['literal'] ?? 'na') }}">{{ $row['literal'] ?? ($row['numerico'] ?? '—') }}</span>@if($row['numerico'] !== null)<small class="d-block text-body-secondary mt-1">{{ $row['numerico'] }} / 20</small>@endif</td><td class="portal-conclusion">{{ $row['conclusion'] ?: 'Sin conclusión descriptiva registrada.' }}</td></tr>
                        @endforeach
                    </tbody></table></div>
                </section>
            @endforeach
        @else
            <div class="portal-empty-state"><span><i class="fa-solid fa-book-open"></i></span><strong>Aún no hay calificaciones consolidadas</strong><p>Las notas aparecerán aquí cuando el equipo docente cierre y consolide cada competencia.</p></div>
        @endif

        @if(count($annualGrades))
            <section class="portal-section-card"><div class="portal-section-heading"><div><span class="section-kicker">CIERRE ANUAL</span><h2>Resumen anual por área</h2><p>Resultados publicados para el año escolar seleccionado.</p></div></div><div class="table-responsive"><table class="table portal-table align-middle mb-0"><thead><tr><th>Área</th><th>Calificación anual</th><th>Acta final</th><th>Estado</th></tr></thead><tbody>@foreach($annualGrades as $row)<tr><td>{{ $row['area'] }}</td><td>{{ $row['literal'] ?? $row['numeric'] ?? '—' }}</td><td><strong>{{ $row['final'] }}</strong></td><td>{{ ucfirst($row['status']) }}</td></tr>@endforeach</tbody></table></div></section>
        @endif
    @else
        <div class="portal-empty-state"><span><i class="fa-solid fa-user-graduate"></i></span><strong>No hay una matrícula en el año activo</strong><p>Selecciona un año escolar activo o consulta con la institución.</p></div>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/portal/portal.js') }}" defer></script>
@endpush
