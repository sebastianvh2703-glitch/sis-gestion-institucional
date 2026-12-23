<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f7f8fa">
    <title>Suscripción {{ $estadoBloqueoSuscripcion }} · {{ config('app.name', 'AulaCore') }}</title>
    <link rel="stylesheet" href="{{ asset('css/font-faces.css') }}">
    <link href="{{ asset('vendor/bootstrap/5.3.9/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/6.7.2/css/all.min.css') }}">
    <style>
        :root { color-scheme: light; }
        body { min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; background: #f7f8fa; color: #172033; font-family: Manrope, system-ui, sans-serif; }
        .subscription-card { width: min(100%, 620px); border: 1px solid #e3e8ef; border-radius: 24px; background: #fff; padding: clamp(1.5rem, 5vw, 3rem); box-shadow: 0 24px 70px #17203312; }
        .brand-mark { width: 48px; height: 48px; display: grid; place-items: center; border-radius: 15px; background: #eef2ff; color: #4f46e5; font-size: 1.2rem; }
        .status-chip { display: inline-flex; gap: .5rem; align-items: center; padding: .45rem .7rem; border-radius: 999px; background: #fff4e5; color: #9a5700; font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; }
    </style>
</head>
<body>
    @php
        $estadoSuscripcionEtiqueta = match ($estadoBloqueoSuscripcion) {
            'suspendida' => 'Suspendida',
            'cancelada' => 'Cancelada',
            'sin_suscripcion_vigente' => 'Sin suscripción vigente',
            'no_vigente' => 'No vigente',
            default => 'Vencida',
        };
        $estadoSuscripcionTitulo = match ($estadoBloqueoSuscripcion) {
            'suspendida' => 'La suscripción está suspendida',
            'cancelada' => 'La suscripción fue cancelada',
            'sin_suscripcion_vigente' => 'La institución no tiene una suscripción vigente',
            'no_vigente' => 'La suscripción no está vigente',
            default => 'La suscripción ha vencido',
        };
    @endphp
    <main class="subscription-card">
        <div class="brand-mark mb-4"><i class="fa-solid fa-school" aria-hidden="true"></i></div>
        <span class="status-chip"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>{{ $estadoSuscripcionEtiqueta }}</span>
        <h1 class="h2 mt-3 mb-2">{{ $estadoSuscripcionTitulo }}</h1>
        <p class="text-secondary mb-4">
            El acceso de {{ $institucion?->nombre_comercial ?? 'esta institución' }} está pausado hasta que un administrador SaaS regularice la suscripción.
            Contacta a la persona responsable de la cuenta para recuperar el acceso.
        </p>
        <dl class="row small border-top pt-3 mb-4">
            <dt class="col-5 text-secondary">Institución</dt><dd class="col-7">{{ $institucion?->nombre_comercial ?? '—' }}</dd>
            <dt class="col-5 text-secondary">Plan registrado</dt><dd class="col-7">{{ $suscripcionBloqueada?->plan?->nombre ?? '—' }}</dd>
            <dt class="col-5 text-secondary">Vigencia hasta</dt><dd class="col-7">{{ $suscripcionBloqueada?->fecha_fin?->format('d/m/Y') ?? 'Sin fecha definida' }}</dd>
        </dl>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-dark w-100 py-2" type="submit"><i class="fa-solid fa-arrow-right-from-bracket me-2" aria-hidden="true"></i>Cerrar sesión</button>
        </form>
    </main>
</body>
</html>
