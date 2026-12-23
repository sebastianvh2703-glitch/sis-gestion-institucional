@extends('layouts.siagie-print')

@section('title', 'Nómina Oficial de Matrícula')

@section('report')
    <article class="siagie-report">
        @include('academic.siagie.partials.header', ['title' => 'Nómina Oficial de Matrícula'])

        <section class="siagie-summary" aria-label="Resumen de matrícula">
            <div><span>Total de registros</span><strong>{{ $report['summary']['registros'] }}</strong></div>
            <div><span>Matriculados</span><strong>{{ $report['summary']['matriculados'] }}</strong></div>
            <div><span>Ingresantes</span><strong>{{ $report['summary']['ingresantes'] }}</strong></div>
            <div><span>Promovidos</span><strong>{{ $report['summary']['promovidos'] }}</strong></div>
            <div><span>Repitentes</span><strong>{{ $report['summary']['repitentes'] }}</strong></div>
            <div><span>Trasladados</span><strong>{{ $report['summary']['trasladados'] }}</strong></div>
            <div><span>Retirados</span><strong>{{ $report['summary']['retirados'] }}</strong></div>
            <div><span>Sexo M / F</span><strong>{{ $report['summary']['sexo_m'] }} / {{ $report['summary']['sexo_f'] }}</strong></div>
        </section>

        <div class="siagie-table-wrap">
            <table class="siagie-table siagie-roster-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Apellido paterno</th>
                        <th>Apellido materno</th>
                        <th>Nombres</th>
                        <th>Documento</th>
                        <th>Código SIAGIE</th>
                        <th>Sexo</th>
                        <th>Fecha nac.</th>
                        <th>Edad</th>
                        <th>Apoderado principal</th>
                        <th>Vínculo / contacto</th>
                        <th>Estado</th>
                        <th>Situación</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['students'] as $student)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $student['apellido_paterno'] }}</td>
                            <td>{{ $student['apellido_materno'] }}</td>
                            <td>{{ $student['nombres'] }}</td>
                            <td>{{ $student['document_type'] }} {{ $student['document'] }}</td>
                            <td>{{ $student['siagie_code'] ?: '—' }}</td>
                            <td>{{ $student['sex'] }}</td>
                            <td>{{ $student['birth_date'] }}</td>
                            <td>{{ $student['age'] ?? '—' }}</td>
                            <td>
                                @if($student['guardian'])
                                    <strong>{{ $student['guardian']['name'] }}</strong>
                                    <small>{{ $student['guardian']['document'] }}</small>
                                @else
                                    <span>Sin registro</span>
                                @endif
                            </td>
                            <td>
                                @if($student['guardian'])
                                    <span>{{ $student['guardian']['relationship'] }}</span>
                                    <small>{{ $student['guardian']['phone'] }}{{ $student['guardian']['email'] ? ' · '.$student['guardian']['email'] : '' }}</small>
                                @else
                                    <span>—</span>
                                @endif
                            </td>
                            <td>{{ $student['enrollment_status'] }}</td>
                            <td>{{ $student['situation'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="13" class="siagie-empty">No hay matrículas con situación registrada para esta sección y año escolar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="siagie-footnote">La edad corresponde a la fecha de emisión. Los datos de apoderado corresponden al vínculo marcado como responsable económico o contacto de emergencia.</p>

        @include('academic.siagie.partials.signatures', [
            'secondSignatureLabel' => 'Secretaría Académica',
            'secondSignatureName' => null,
        ])
    </article>
@endsection
