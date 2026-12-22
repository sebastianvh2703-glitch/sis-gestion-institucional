@extends('layouts.app')

@section('title', 'Notificaciones')

@section('content')
    <div class="module-heading notification-page-heading">
        <div><div class="eyebrow"><span class="eyebrow-line"></span> CENTRO PERSONAL <span class="eyebrow-dot">·</span> AVISOS</div><h1>Tu bandeja</h1><p>Alertas del colegio y actividad que requiere tu atención.</p></div>
        <div class="notification-page-actions">
            <button class="btn btn-outline-primary" type="button" data-notification-read-all-page><i class="fa-solid fa-check-double me-2"></i>Marcar todo leído</button>
            <a class="btn btn-primary app-primary-button" href="{{ route('notifications.preferences') }}"><i class="fa-solid fa-sliders me-2"></i>Preferencias</a>
        </div>
    </div>

    <section class="notification-inbox" data-notification-inbox data-summary-url="{{ route('notifications.summary') }}" data-read-url="{{ url('/notificaciones') }}" data-read-all-url="{{ route('notifications.read-all') }}">
        <div class="notification-inbox-list" data-notification-inbox-list>
            @forelse($notifications as $notification)
                <article class="notification-inbox-item {{ $notification->leida_at ? '' : 'is-unread' }}" data-notification-id="{{ $notification->id }}">
                    <span class="notification-inbox-icon"><i class="fa-solid {{ $notification->prioridad === 'critica' ? 'fa-triangle-exclamation' : 'fa-bell' }}"></i></span>
                    <div class="notification-inbox-copy"><div class="notification-inbox-meta"><span>{{ ucfirst($notification->modulo) }}</span><time datetime="{{ $notification->created_at?->toIso8601String() }}">{{ $notification->created_at?->diffForHumans() }}</time></div><h2>{{ $notification->titulo }}</h2><p>{{ $notification->mensaje }}</p></div>
                    <button class="notification-inbox-open" type="button" data-notification-read-item="{{ $notification->id }}" data-action-url="{{ $notification->url_accion ?: route('notifications.index') }}" aria-label="Marcar como leída y abrir {{ $notification->titulo }}"><i class="fa-solid fa-arrow-up-right-from-square"></i></button>
                </article>
            @empty
                <div class="notification-empty-state"><span><i class="fa-regular fa-bell-slash"></i></span><h2>Tu bandeja está al día</h2><p>Cuando haya novedades para ti, las verás aquí.</p></div>
            @endforelse
        </div>
        <div class="notification-inbox-footer"><span>Se muestran hasta 100 avisos recientes.</span><a href="{{ route('notifications.preferences') }}">Configura alertas por dispositivo <i class="fa-solid fa-arrow-right"></i></a></div>
    </section>
@endsection

