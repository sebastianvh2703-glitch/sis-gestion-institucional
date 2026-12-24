@extends('layouts.app')

@section('title', 'Preferencias de notificaciones')

@section('content')
    <div class="ui-treasury-social ui-ts-notification-preferences">
        <x-ui.page-header title="Preferencias de alertas" description="Elige en qué dispositivo quieres recibir avisos inmediatos." eyebrow="Centro personal · Dispositivos" class="notification-page-heading">
            <x-slot:actions><a class="btn btn-light" href="{{ route('notifications.index') }}"><i class="fa-solid fa-arrow-left me-2"></i>Volver a notificaciones</a></x-slot:actions>
        </x-ui.page-header>

    <section class="notification-preferences-grid" data-notification-preferences data-subscribe-url="{{ $subscribeUrl }}" data-unsubscribe-url="{{ $unsubscribeUrl }}" data-test-url="{{ $testUrl }}" data-push-public-key="{{ $publicKey }}" data-push-enabled="{{ $pushEnabled ? '1' : '0' }}">
        <article class="notification-preference-card notification-device-card">
            <div class="notification-device-heading"><span class="notification-device-icon rounded-circle"><i class="fa-solid fa-mobile-screen-button"></i></span><x-ui.badge :variant="$pushEnabled ? 'success' : 'warning'">{{ $pushEnabled ? 'VAPID configurado' : 'Falta configurar VAPID' }}</x-ui.badge></div>
            <h2>Este dispositivo</h2>
            <p>La bandeja de AulaCore siempre conserva los avisos. Web Push agrega una alerta nativa cuando la aplicación no está abierta.</p>
            <div class="notification-preference-status"><span class="notification-status-dot" data-push-status-dot></span><span data-push-permission aria-live="polite">Comprobando permisos del navegador…</span></div>
            <div class="notification-device-actions">
                <button class="btn btn-primary app-primary-button" type="button" data-push-enable @disabled(!$pushEnabled || $publicKey === '')><i class="fa-regular fa-bell me-2"></i>Activar notificaciones en este dispositivo</button>
                <button class="btn btn-light" type="button" data-push-disable hidden>Desactivar en este dispositivo</button>
                <button class="btn btn-outline-primary" type="button" data-push-test><i class="fa-solid fa-paper-plane me-2"></i>Enviar notificación de prueba</button>
            </div>
            <div class="ios-pwa-guide notification-ios-guide" data-ios-pwa-guide hidden>
                <strong>Cómo activar en iPhone o iPad</strong>
                <span>1. En Safari, pulsa <b>Compartir</b> y selecciona <b>Añadir a pantalla de inicio</b>.</span>
                <span>2. Abre AulaCore desde el icono de inicio y vuelve a pulsar “Activar notificaciones”.</span>
            </div>
            @unless($pushEnabled)<p class="notification-setup-note"><i class="fa-solid fa-circle-info"></i> Genera y configura las llaves VAPID del servidor para habilitar Web Push.</p>@endunless
            <p class="notification-active-devices">Dispositivos activos asociados a tu cuenta: <strong>{{ $activeSubscriptions }}</strong></p>
        </article>

        <article class="notification-preference-card notification-privacy-card">
            <span class="notification-privacy-icon"><i class="fa-solid fa-shield-halved"></i></span><span class="section-kicker">PRIVACIDAD POR DISEÑO</span>
            <h2>El detalle se queda en AulaCore</h2>
            <p>Las alertas del sistema operativo solo indican que hay una novedad. No incluyen montos de deuda, diagnósticos médicos ni contenido privado del chat.</p>
            <ul><li><i class="fa-solid fa-check"></i> Cifrado Web Push con VAPID</li><li><i class="fa-solid fa-check"></i> Puedes desactivar cada dispositivo</li><li><i class="fa-solid fa-check"></i> La campanita funciona aunque Push no esté disponible</li></ul>
        </article>
    </section>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/ui-treasury-social.css') }}">
@endpush

