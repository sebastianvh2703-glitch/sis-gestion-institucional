<header class="siagie-heading">
    <div class="siagie-kicker">FORMATO INSTITUCIONAL DE EXPORTACIÓN · SIAGIE · EDUCACIÓN BÁSICA REGULAR</div>
    <h1>{{ $title }}</h1>
    <h2>{{ $report['header']['institution'] }}</h2>
    <dl class="siagie-metadata">
        <div><dt>Código Modular</dt><dd>{{ $report['header']['modular_code'] ?: 'No registrado' }}</dd></div>
        <div><dt>Sede</dt><dd>{{ $report['header']['site'] }} <span>{{ $report['header']['site_code'] }}</span></dd></div>
        <div><dt>Año Escolar</dt><dd>{{ $report['header']['year'] }}</dd></div>
        <div><dt>Nivel</dt><dd>{{ $report['header']['level'] }}</dd></div>
        <div><dt>Grado</dt><dd>{{ $report['header']['grade'] }}</dd></div>
        <div><dt>Sección</dt><dd>{{ $report['header']['section'] }}</dd></div>
        <div><dt>Tutor asignado</dt><dd>{{ $report['header']['tutor'] ?: 'Sin tutor asignado' }}</dd></div>
        <div><dt>Fecha de emisión</dt><dd>{{ $report['header']['issued_at'] }}</dd></div>
    </dl>
</header>
