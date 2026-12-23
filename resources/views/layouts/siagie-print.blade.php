<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ config('app.name', 'AulaCore') }}</title>
    <link rel="stylesheet" href="{{ asset('css/font-faces.css') }}">
    <link rel="stylesheet" href="{{ asset('css/siagie-print.css') }}">
</head>
<body>
    <nav class="siagie-toolbar" aria-label="Acciones del documento">
        <a href="{{ route('academic.sections.index') }}">Volver a secciones</a>
        <div>
            <a class="siagie-button siagie-button-secondary" href="{{ $csvUrl }}">Descargar CSV</a>
            <button class="siagie-button" type="button" data-siagie-print>Imprimir / Guardar como PDF</button>
        </div>
    </nav>
    <main class="siagie-document">
        @yield('report')
    </main>
    <script src="{{ asset('js/academic/siagie-exports.js') }}" defer></script>
</body>
</html>
