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
    $subscriptionPageTitle = 'Suscripción '.$estadoBloqueoSuscripcion.' · '.config('app.name', 'AulaCore');
@endphp

<x-access-layout
    :page-title="$subscriptionPageTitle"
    eyebrow="ESTADO DE LA CUENTA"
    :heading="$estadoSuscripcionTitulo"
    description="El acceso institucional está restringido mientras se regulariza la suscripción."
>
    <div class="access-status" role="status">
        <span class="assurance-icon"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i></span>
        <span class="access-status-label">{{ $estadoSuscripcionEtiqueta }}</span>
    </div>
    <p class="access-explanation">
        El acceso de {{ $institucion?->nombre_comercial ?? 'esta institución' }} está pausado hasta que un administrador SaaS regularice la suscripción.
        Contacta a la persona responsable de la cuenta para recuperar el acceso.
    </p>
    <dl class="access-details">
        <div><dt>Institución</dt><dd>{{ $institucion?->nombre_comercial ?? '—' }}</dd></div>
        <div><dt>Plan registrado</dt><dd>{{ $suscripcionBloqueada?->plan?->nombre ?? '—' }}</dd></div>
        <div><dt>Vigencia hasta</dt><dd>{{ $suscripcionBloqueada?->fecha_fin?->format('d/m/Y') ?? 'Sin fecha definida' }}</dd></div>
    </dl>
    <form method="POST" action="{{ route('logout') }}" class="auth-form">
        @csrf
        <button class="btn login-submit auth-logout" type="submit">
            <span>Cerrar sesión</span>
            <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
        </button>
    </form>
</x-access-layout>
