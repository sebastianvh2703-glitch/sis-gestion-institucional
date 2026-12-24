@extends('layouts.app')

@section('title', 'Agenda digital')

@section('content')
    <div class="ui-treasury-social ui-ts-agenda">
        <x-ui.page-header title="Agenda digital" description="Tareas, reconocimientos y avisos de cada estudiante, con lectura familiar trazable." eyebrow="Social · Acompañamiento" class="social-heading">
            <x-slot:actions>
                @if($can_create)
                    <button class="btn btn-primary app-primary-button" type="button" data-open-agenda><i class="fa-solid fa-plus me-2"></i>Nuevo registro</button>
                @endif
            </x-slot:actions>
        </x-ui.page-header>

    <section class="agenda-workspace">
        <form class="social-filter-bar agenda-filter-bar" method="GET" action="{{ route('social.agenda.index') }}">
            <label class="form-field"><span>Sección</span><select class="form-select" name="seccion_id"><option value="">Todas mis secciones</option>@foreach($sections as $section)<option value="{{ $section->id }}" @selected((string) ($filters['seccion_id'] ?? '') === (string) $section->id)>{{ $section->grado?->nombre }} · {{ $section->nombre }}</option>@endforeach</select></label>
            <label class="form-field"><span>Estudiante</span><select class="form-select" name="estudiante_id"><option value="">Todos</option>@foreach($students as $student)<option value="{{ $student['id'] }}" data-section="{{ $student['section_id'] }}" @selected((string) ($filters['estudiante_id'] ?? '') === (string) $student['id'])>{{ $student['name'] }}</option>@endforeach</select></label>
            <label class="form-field"><span>Tipo de registro</span><select class="form-select" name="tipo"><option value="">Todos</option>@foreach(['tarea' => 'Tarea', 'conducta_positiva' => 'Conducta positiva', 'conducta_negativa' => 'Conducta negativa', 'incidencia_medica' => 'Incidencia médica', 'comunicado_aula' => 'Comunicado de aula', 'citacion' => 'Citación'] as $value => $label)<option value="{{ $value }}" @selected(($filters['tipo'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
            <div class="social-filter-actions"><button class="btn btn-outline-primary" type="submit"><i class="fa-solid fa-filter me-2"></i>Filtrar</button><a class="btn btn-light" href="{{ route('social.agenda.index') }}">Limpiar</a></div>
        </form>

        <div class="agenda-feed-list">
            @forelse($events as $event)
                @php
                    $typeLabels = ['tarea' => 'Tarea', 'conducta_positiva' => 'Conducta positiva', 'conducta_negativa' => 'Conducta negativa', 'incidencia_medica' => 'Incidencia médica', 'comunicado_aula' => 'Comunicado de aula', 'citacion' => 'Citación'];
                    $typeIcons = ['tarea' => 'fa-book-open', 'conducta_positiva' => 'fa-star', 'conducta_negativa' => 'fa-circle-exclamation', 'incidencia_medica' => 'fa-kit-medical', 'comunicado_aula' => 'fa-bullhorn', 'citacion' => 'fa-calendar-check'];
                    $typeVariants = ['tarea' => 'info', 'conducta_positiva' => 'success', 'conducta_negativa' => 'danger', 'incidencia_medica' => 'danger', 'comunicado_aula' => 'info', 'citacion' => 'warning'];
                @endphp
                <article class="agenda-event-card agenda-event-{{ $event['tipo'] }}">
                    <div class="agenda-event-icon rounded-circle"><i class="fa-solid {{ $typeIcons[$event['tipo']] ?? 'fa-calendar' }}"></i></div>
                    <div class="agenda-event-body">
                        <div class="agenda-event-meta"><x-ui.badge :variant="$typeVariants[$event['tipo']] ?? 'neutral'" class="agenda-type-pill">{{ $typeLabels[$event['tipo']] ?? ucfirst($event['tipo']) }}</x-ui.badge><time class="tabular-nums">{{ \Illuminate\Support\Carbon::parse($event['fecha_evento'])->format('d/m/Y') }}</time><span>{{ $event['seccion'] }}</span></div>
                        <h2>{{ $event['titulo'] }}</h2>
                        <p>{!! nl2br(e($event['descripcion'])) !!}</p>
                        <div class="agenda-event-footer"><span><i class="fa-solid fa-user-pen"></i> {{ $event['autor'] }} · {{ $event['estudiante'] }}</span>
                            @if($event['sticker_codigo'])<span class="reinforcement-sticker"><i class="fa-solid fa-award"></i> {{ \App\Support\SchoolLabels::value($event['sticker_codigo']) }}</span>@endif
                            @if($event['requiere_firma_padre'])
                                @if($event['firmado'])<span class="signature-status is-signed"><i class="fa-solid fa-circle-check"></i> Leído {{ \Illuminate\Support\Carbon::parse($event['fecha_firma_lectura'])->format('d/m · H:i') }}</span>
                                @elseif($event['can_sign'])<button class="btn btn-sm btn-outline-primary" type="button" data-sign-event data-endpoint="{{ $signBase }}/{{ $event['id'] }}/firmar"><i class="fa-solid fa-pen-nib me-1"></i>Firmar lectura</button>
                                @else<span class="signature-status"><i class="fa-regular fa-clock"></i> Pendiente de lectura</span>@endif
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <x-ui.empty-state title="No hay registros en esta selección" description="Cuando el equipo publique una tarea o aviso, aparecerá aquí." icon="fa-regular fa-calendar">
                    <x-slot:actions>
                        @if($can_create)
                            <button class="btn btn-outline-primary" type="button" data-open-agenda><i class="fa-solid fa-plus me-2"></i>Nuevo registro</button>
                        @endif
                    </x-slot:actions>
                </x-ui.empty-state>
            @endforelse
        </div>
        @if($events->hasPages())<div class="social-pagination">{{ $events->links() }}</div>@endif
    </section>

    @if($can_create)
        <div class="modal fade" id="agendaModal" tabindex="-1" aria-labelledby="agendaModalTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content record-modal">
            <div class="modal-header record-modal-header"><div><span class="section-kicker">REGISTRO DE ACOMPAÑAMIENTO</span><h2 class="modal-title" id="agendaModalTitle">Nuevo evento de agenda</h2><p class="mb-0">Elige una sección para acotar la lista de estudiantes.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <form data-agenda-form data-endpoint="{{ $createUrl }}" novalidate><div class="modal-body">
                <div class="form-grid form-grid-2">
                    <label class="form-field"><span>Sección *</span><select class="form-select" data-agenda-section required><option value="">Selecciona una sección</option>@foreach($sections as $section)<option value="{{ $section->id }}">{{ $section->grado?->nombre }} · {{ $section->nombre }}</option>@endforeach</select><span class="invalid-feedback"></span></label>
                    <label class="form-field"><span>Estudiante *</span><select class="form-select" name="matricula_id" data-agenda-student required><option value="">Selecciona estudiante</option>@foreach($students as $student)<option value="{{ $student['matricula_id'] }}" data-section="{{ $student['section_id'] }}" data-level="{{ $student['level'] }}">{{ $student['name'] }} · {{ $student['section'] }}</option>@endforeach</select><span class="invalid-feedback"></span></label>
                    <label class="form-field"><span>Tipo *</span><select class="form-select" name="tipo" data-agenda-type required><option value="">Selecciona tipo</option>@foreach(['tarea' => 'Tarea', 'conducta_positiva' => 'Conducta positiva', 'conducta_negativa' => 'Conducta negativa', 'incidencia_medica' => 'Incidencia médica', 'comunicado_aula' => 'Comunicado de aula', 'citacion' => 'Citación'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select><span class="invalid-feedback"></span></label>
                    <label class="form-field"><span>Fecha del evento *</span><input class="form-control" type="date" name="fecha_evento" required><span class="invalid-feedback"></span></label>
                    <label class="form-field form-field-wide"><span>Título *</span><input class="form-control" name="titulo" maxlength="180" required><span class="invalid-feedback"></span></label>
                    <label class="form-field form-field-wide"><span>Descripción *</span><textarea class="form-control" name="descripcion" rows="3" maxlength="10000" required></textarea><span class="invalid-feedback"></span></label>
                    <label class="form-field"><span>Fecha de entrega (opcional)</span><input class="form-control" type="datetime-local" name="fecha_entrega"><span class="invalid-feedback"></span></label>
                    <label class="form-check agenda-sign-switch"><input class="form-check-input" type="checkbox" name="requiere_firma_padre" value="1" checked><span class="form-check-label">Solicitar firma de lectura</span></label>
                </div>
                <div class="sticker-picker" data-sticker-picker hidden><div><span class="section-kicker">REFUERZO POSITIVO</span><small>Stickers disponibles para Inicial y Primaria.</small></div><input type="hidden" name="sticker_codigo" data-sticker-value>
                    <div class="sticker-choice-list">@foreach(['estrella_dorada' => ['fa-star', 'Estrella'], 'corazon_azul' => ['fa-heart', 'Corazón'], 'manos_amigas' => ['fa-hands-holding-child', 'Amistad'], 'libro_lector' => ['fa-book-open', 'Lectura'], 'gran_esfuerzo' => ['fa-medal', 'Esfuerzo'], 'semilla_verde' => ['fa-seedling', 'Progreso']] as $code => [$icon, $label])<button type="button" class="sticker-choice" data-sticker-choice="{{ $code }}"><i class="fa-solid {{ $icon }}"></i><span>{{ $label }}</span></button>@endforeach</div>
                </div>
            </div><div class="modal-footer record-modal-footer"><span class="modal-footnote"><i class="fa-solid fa-user-shield"></i> La confirmación queda vinculada al apoderado.</span><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary app-primary-button" type="submit" data-agenda-submit><i class="fa-solid fa-check me-2"></i>Guardar evento</button></div></form>
        </div></div></div>
    @endif
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/ui-treasury-social.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/social/agenda.js') }}" defer></script>
@endpush
