@extends('layouts.siagie-print')

@section('title', 'Acta Consolidada de Evaluación')

@section('report')
    <article class="siagie-report">
        @include('academic.siagie.partials.header', ['title' => 'Acta Consolidada de Evaluación'])

        <form class="siagie-period-filter" method="get" action="{{ route('academic.siagie.acta', ['seccion' => $sectionId]) }}">
            <label for="siagie-period">Periodo evaluado</label>
            <select id="siagie-period" name="periodo_id">
                <option value="">Consolidado anual</option>
                @foreach($report['period_options'] as $option)
                    <option value="{{ $option['id'] }}" @selected((int) $report['period']['id'] === (int) $option['id'])>{{ $option['name'] }}</option>
                @endforeach
            </select>
            <button class="siagie-button" type="submit">Consultar</button>
        </form>

        <section class="siagie-acta-context" aria-label="Periodo de evaluación">
            <div><span>Periodo evaluado</span><strong>{{ $report['period']['name'] }}</strong></div>
            <div><span>Escala configurada</span><strong>{{ $report['scale'] }}</strong></div>
            <div><span>Asistencia acumulada</span><strong>Control general de ingreso</strong></div>
        </section>

        <section class="siagie-summary" aria-label="Resumen del acta">
            @foreach($report['summary'] as $label => $value)
                <div><span>{{ $label }}</span><strong>{{ $value }}</strong></div>
            @endforeach
        </section>

        <div class="siagie-table-wrap">
            <table class="siagie-table siagie-acta-table">
                <thead>
                    <tr>
                        <th rowspan="2">#</th>
                        <th rowspan="2">Apellidos y nombres</th>
                        <th rowspan="2">Documento</th>
                        <th rowspan="2">Código SIAGIE</th>
                        <th colspan="3">Asistencia</th>
                        @foreach($report['columns'] as $column)
                            <th rowspan="2">
                                {{ $column['area'] }}
                                @if($column['competency'])
                                    <small>{{ $column['competency'] }}</small>
                                @endif
                            </th>
                        @endforeach
                        <th rowspan="2">Situación final</th>
                    </tr>
                    <tr>
                        <th>Pres.</th><th>Tard.</th><th>Falt.</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['students'] as $student)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $student['full_name'] }}</td>
                            <td>{{ $student['document'] }}</td>
                            <td>{{ $student['siagie_code'] ?: '—' }}</td>
                            <td>{{ $student['attendance']['presentes'] }}</td>
                            <td>{{ $student['attendance']['tardanzas'] }}</td>
                            <td>{{ $student['attendance']['faltas'] }}</td>
                            @foreach($report['columns'] as $column)
                                <td>{{ $student['grades'][$column['key']] ?? '—' }}</td>
                            @endforeach
                            <td>{{ $student['situation'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ 8 + count($report['columns']) }}" class="siagie-empty">No hay matrículas con situación registrada para esta sección y año escolar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="siagie-footnote">
            La asistencia cuenta registros de control general de ingreso, no asistencias por curso. Las calificaciones muestran los consolidados por competencia del periodo o finales por área; no se calculan resultados de promoción no almacenados.
        </p>

        @include('academic.siagie.partials.signatures', [
            'secondSignatureLabel' => 'Tutor(a) / Docente',
            'secondSignatureName' => $report['header']['tutor'],
        ])
    </article>
@endsection
