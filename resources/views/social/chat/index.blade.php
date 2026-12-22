@extends('layouts.app')

@section('title', 'Chat auditado')

@section('content')
    <div class="module-heading social-heading chat-page-heading">
        <div><div class="eyebrow"><span class="eyebrow-line"></span> SOCIAL <span class="eyebrow-dot">·</span> COMUNICACIÓN SEGURA</div><h1>Chat <span class="heading-ampersand">auditado</span></h1><p>Conversaciones vinculadas al año escolar y sus participantes autorizados.</p></div>
        <div class="d-flex align-items-center gap-2">
            @if(count($conversation_targets) > 0)
                <button class="btn btn-primary app-primary-button" type="button" data-bs-toggle="modal" data-bs-target="#newChatModal">
                    <i class="fa-solid fa-plus me-1"></i>Nueva conversación
                </button>
            @endif
            <span class="chat-privacy-note"><i class="fa-solid fa-shield-halved"></i> Historial institucional</span>
        </div>
    </div>

    <section class="chat-workspace" data-chat-workspace
        data-messages-base="{{ $messagesBase }}" data-block-base="{{ $blockBase }}"
        data-current-user="{{ auth()->id() }}" data-can-block="{{ $can_block ? '1' : '0' }}">
        <aside class="chat-inbox-panel" aria-label="Conversaciones">
            <header class="chat-inbox-header"><div><span class="section-kicker">MENSAJERÍA</span><h2>Conversaciones</h2></div><span class="chat-conversation-count">{{ $conversations->count() }}</span></header>
            <div class="chat-conversation-list">
                @forelse($conversations as $conversation)
                    @php
                        $otherNames = $conversation->participantes->where('user_id', '!=', auth()->id())->pluck('user.name')->filter()->join(', ');
                        $conversationStudent = $conversation->estudianteReferencia;
                    @endphp
                    <button type="button" class="chat-conversation-item {{ $selected?->id === $conversation->id ? 'is-active' : '' }}" data-chat-conversation
                        data-id="{{ $conversation->id }}" data-state="{{ $conversation->estado }}"
                        data-title="{{ $otherNames ?: ($conversationStudent?->nombres ?? 'Conversación') }}"
                        data-student="{{ trim(($conversationStudent?->nombres ?? '').' '.($conversationStudent?->apellido_paterno ?? '').' '.($conversationStudent?->apellido_materno ?? '')) }}">
                        <span class="chat-contact-avatar"><i class="fa-regular fa-comments"></i></span>
                        <span class="chat-conversation-copy"><strong>{{ $otherNames ?: 'Conversación institucional' }}</strong><small>{{ $conversationStudent ? 'Estudiante: '.$conversationStudent->nombres.' '.$conversationStudent->apellido_paterno : \App\Support\SchoolLabels::value($conversation->tipo) }}</small><span>{{ \Illuminate\Support\Str::limit($conversation->ultimoMensaje?->contenido ?? 'Inicia la conversación', 64) }}</span></span>
                        <span class="chat-conversation-meta"><time>{{ $conversation->ultimo_mensaje_at?->format('H:i') }}</time><i class="chat-state-dot {{ $conversation->estado === 'activa' ? 'is-live' : 'is-closed' }}"></i></span>
                    </button>
                @empty
                    <div class="chat-inbox-empty"><i class="fa-regular fa-message"></i><strong>Sin conversaciones</strong><span>Cuando se inicie un chat autorizado, aparecerá aquí.</span></div>
                @endforelse
            </div>
        </aside>

        <section class="chat-thread-panel" aria-label="Hilo de conversación">
            @if($selected)
                <header class="chat-thread-header" data-chat-thread-header>
                    <span class="chat-contact-avatar"><i class="fa-regular fa-comments"></i></span>
                    <div class="chat-thread-identity"><strong data-thread-title>{{ $selected->participantes->where('user_id', '!=', auth()->id())->pluck('user.name')->filter()->join(', ') ?: 'Conversación institucional' }}</strong><small data-thread-student>{{ $selected->estudianteReferencia ? trim($selected->estudianteReferencia->nombres.' '.$selected->estudianteReferencia->apellido_paterno.' '.$selected->estudianteReferencia->apellido_materno) : \App\Support\SchoolLabels::value($selected->tipo) }}</small></div>
                    <span class="badge rounded-pill {{ $selected->estado === 'activa' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}" data-thread-state>{{ $selected->estado === 'activa' ? 'Activa' : ($selected->estado === 'bloqueada_por_direccion' ? 'Bloqueada' : 'Archivada') }}</span>
                    @if($can_block && $selected->estado !== 'bloqueada_por_direccion')<button class="btn btn-sm btn-outline-danger ms-auto" type="button" data-block-chat data-id="{{ $selected->id }}"><i class="fa-solid fa-lock me-1"></i>Bloquear hilo</button>@endif
                </header>
                <div class="chat-message-list" data-chat-messages aria-live="polite"><div class="chat-loading-state"><span class="spinner-border spinner-border-sm"></span> Cargando mensajes…</div></div>
                <form class="chat-composer" data-chat-composer data-id="{{ $selected->id }}" data-state="{{ $selected->estado }}">
                    <label class="visually-hidden" for="chatMessage">Escribe un mensaje</label>
                    <textarea class="form-control" id="chatMessage" name="contenido" rows="1" maxlength="4000" placeholder="Escribe un mensaje…" @disabled($selected->estado !== 'activa') required></textarea>
                    <button class="btn btn-primary app-primary-button" type="submit" data-chat-send @disabled($selected->estado !== 'activa')><i class="fa-solid fa-paper-plane"></i><span>Enviar</span></button>
                    <small>Los mensajes se conservan en el historial institucional.</small>
                </form>
            @else
                <div class="chat-thread-empty"><span><i class="fa-regular fa-message"></i></span><strong>Selecciona una conversación</strong><p>El hilo y los mensajes aparecerán en este panel.</p></div>
            @endif
        </section>
    </section>

    @if(count($conversation_targets) > 0)
        <div class="modal fade" id="newChatModal" tabindex="-1" aria-labelledby="newChatModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form data-create-chat-form data-url="{{ $create_conversation_url }}">
                        @csrf
                        <div class="modal-header">
                            <div><span class="section-kicker">COMUNICACIÓN SEGURA</span><h2 class="modal-title fs-5" id="newChatModalLabel">Iniciar conversación</h2></div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label" for="chatRecipient">Persona</label>
                            <select class="form-select mb-3" id="chatRecipient" name="recipient_user_id" required>
                                <option value="">Selecciona una persona</option>
                                @foreach($conversation_targets as $target)
                                    <option value="{{ $target->id }}">{{ $target->name }}</option>
                                @endforeach
                            </select>
                            <label class="form-label" for="chatStudentReference">Estudiante relacionado <span class="text-muted">(opcional)</span></label>
                            <select class="form-select" id="chatStudentReference" name="estudiante_referencia_id">
                                <option value="">Sin referencia</option>
                                @foreach($conversation_students as $studentOption)
                                    <option value="{{ $studentOption->id }}">{{ trim($studentOption->nombres.' '.$studentOption->apellido_paterno.' '.$studentOption->apellido_materno) }}</option>
                                @endforeach
                            </select>
                            <div class="form-text mt-2">Solo aparecen contactos autorizados para tu rol, sede y año escolar.</div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" data-create-chat-submit><i class="fa-solid fa-comments me-1"></i>Iniciar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/social/chat.js') }}" defer></script>
@endpush
