@extends('layouts.app')

@section('title', 'Libreta de '.$student->nombres)

@section('content')
<div class="portal-page portal-print-page portal-print-grade">
    <div class="portal-print-toolbar"><a class="btn btn-outline-secondary" href="{{ route('portal.grades.index', ['estudiante_id' => $student->id]) }}"><i class="fa-solid fa-arrow-left"></i> Volver a notas</a><button class="btn btn-primary" type="button" data-print-page><i class="fa-solid fa-print"></i> Imprimir libreta</button></div>
    <article class="report-sheet">
        <header class="report-header">
            <div class="report-brand">
                @if($showInstitutionLogo && $institution->logo_path)<img src="{{ \Illuminate\Support\Facades\Storage::url($institution->logo_path) }}" alt="Logo de {{ $institution->nombre_comercial }}">@else<span class="report-brand-mark"><i class="fa-solid fa-book-open-reader"></i></span>@endif
                <div><strong>{{ $institution->nombre_comercial }}</strong><small>{{ $institution->razon_social }}</small></div>
            </div>
            <div class="report-title"><span>EDUCACIÓN BÁSICA REGULAR</span><h1>Libreta de aprendizaje</h1><p>{{ $schoolYear->nombre }}</p></div>
        </header>

        <section class="report-student-data"><div><small>ESTUDIANTE</small><strong>{{ trim($student->nombres.' '.$student->apellido_paterno.' '.$student->apellido_materno) }}</strong></div><div><small>NIVEL Y GRADO</small><strong>{{ $enrollment->seccion->grado->nivel->nombre }} · {{ $enrollment->seccion->grado->nombre }}</strong></div><div><small>SECCIÓN</small><strong>{{ $enrollment->seccion->nombre }}</strong></div><div><small>CÓDIGO DE MATRÍCULA</small><strong>{{ $enrollment->codigo_matricula }}</strong></div></section>

        @forelse(collect($grades)->groupBy('area') as $area => $rows)
            <section class="report-area"><h2>{{ $area }}</h2><x-ui.table-shell density="compact" class="report-table-shell"><div class="table-responsive"><table class="report-table"><thead><tr><th>Competencia</th><th>Período</th><th>Logro</th><th>Conclusión descriptiva</th></tr></thead><tbody>@foreach($rows as $row)@php($gradeVariant = match(strtoupper($row['literal'] ?? '')){'AD', 'A'=>'success','B'=>'warning','C'=>'danger',default=>'neutral'})<tr><td>{{ $row['competencia'] }}</td><td>{{ $row['periodo'] }}</td><td class="tabular-nums"><x-ui.badge :variant="$gradeVariant" class="grade-chip">{{ $row['literal'] ?? $row['numerico'] ?? '—' }}</x-ui.badge></td><td>{{ $row['conclusion'] ?: 'Sin conclusión registrada.' }}</td></tr>@endforeach</tbody></table></div></x-ui.table-shell></section>
        @empty
            <div class="report-empty">No hay calificaciones consolidadas para mostrar en este año escolar.</div>
        @endforelse

        @if($annualGrades->isNotEmpty())
            <section class="report-area"><h2>Resumen anual</h2><x-ui.table-shell density="compact" class="report-table-shell"><div class="table-responsive"><table class="report-table"><thead><tr><th>Área curricular</th><th>Calificación anual</th><th>Acta final</th><th>Estado</th></tr></thead><tbody>@foreach($annualGrades as $grade)@php($annualVariant = match(strtoupper($grade->calificacion_anual_literal ?? '')){'AD', 'A'=>'success','B'=>'warning','C'=>'danger',default=>'neutral'})<tr><td>{{ $grade->malla?->area?->nombre }}</td><td class="tabular-nums"><x-ui.badge :variant="$annualVariant" class="grade-chip">{{ $grade->calificacion_anual_literal ?? $grade->calificacion_anual_numerica ?? '—' }}</x-ui.badge></td><td class="tabular-nums"><strong>{{ $grade->calificacion_final_acta }}</strong></td><td>{{ ucfirst($grade->estado_final) }}</td></tr>@endforeach</tbody></table></div></x-ui.table-shell></section>
        @endif

        <footer class="report-legend"><strong>Escala de logro EBR</strong><span><b>AD</b> Logro destacado</span><span><b>A</b> Logro esperado</span><span><b>B</b> En proceso</span><span><b>C</b> En inicio</span></footer>
        <div class="report-signatures"><span>Firma del tutor o tutora</span><span>Firma de madre, padre o apoderado</span></div>
    </article>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/portal/portal.js') }}" defer></script>
@endpush
