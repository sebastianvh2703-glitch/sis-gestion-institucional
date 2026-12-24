@extends('layouts.app')

@section('title', 'Comunicados y noticias')

@section('content')
    <div class="ui-treasury-social ui-ts-communications">
        <x-ui.page-header title="Comunicados y noticias" description="Información institucional segmentada para cada familia y equipo educativo." eyebrow="Social · Comunidad" class="social-heading">
            <x-slot:actions>
                @if($can_publish)
                    <button class="btn btn-primary app-primary-button" type="button" data-open-publication><i class="fa-solid fa-plus me-2"></i>Publicar comunicado</button>
                @endif
            </x-slot:actions>
        </x-ui.page-header>

    <section class="social-feed-shell">
        <form class="social-filter-bar" method="GET" action="{{ $feedUrl }}">
            <label class="form-field"><span>Segmentación</span><select class="form-select" name="alcance"><option value="">Todos los alcances</option>@foreach(['institucion' => 'Institución', 'sede' => 'Sede', 'nivel' => 'Nivel', 'grado' => 'Grado', 'seccion' => 'Sección'] as $value => $label)<option value="{{ $value }}" @selected(($filters['alcance'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="form-field"><span>Sede</span><select class="form-select" name="sede_id"><option value="">Todas</option>@foreach($sedes as $option)<option value="{{ $option->id }}" @selected((string) ($filters['sede_id'] ?? '') === (string) $option->id)>{{ $option->nombre }}</option>@endforeach</select></label>
            <label class="form-field"><span>Nivel</span><select class="form-select" name="nivel_id"><option value="">Todos</option>@foreach($niveles as $option)<option value="{{ $option->id }}" @selected((string) ($filters['nivel_id'] ?? '') === (string) $option->id)>{{ $option->sede?->nombre }} · {{ $option->nombre }}</option>@endforeach</select></label>
            <label class="form-field"><span>Grado</span><select class="form-select" name="grado_id"><option value="">Todos</option>@foreach($grados as $option)<option value="{{ $option->id }}" @selected((string) ($filters['grado_id'] ?? '') === (string) $option->id)>{{ $option->nivel?->nombre }} · {{ $option->nombre }}</option>@endforeach</select></label>
            <label class="form-field"><span>Sección</span><select class="form-select" name="seccion_id"><option value="">Todas</option>@foreach($secciones as $option)<option value="{{ $option->id }}" @selected((string) ($filters['seccion_id'] ?? '') === (string) $option->id)>{{ $option->grado?->nombre }} · {{ $option->nombre }}</option>@endforeach</select></label>
            <div class="social-filter-actions"><button class="btn btn-outline-primary" type="submit"><i class="fa-solid fa-filter me-2"></i>Filtrar</button><a class="btn btn-light" href="{{ $feedUrl }}">Limpiar</a></div>
        </form>

        <div class="social-feed-list">
            @forelse($posts as $post)
                <article class="social-post-card {{ $post->fijado ? 'is-pinned' : '' }}">
                    <header class="social-post-header">
                        <span class="social-post-mark"><i class="fa-regular fa-newspaper"></i></span>
                        <div class="social-post-byline"><strong>{{ $post->autor?->name ?? 'Equipo institucional' }}</strong><span class="tabular-nums">{{ $post->fecha_publicacion?->format('d/m/Y · H:i') }}</span></div>
                        @if($post->fijado)<x-ui.badge variant="warning" class="social-pin-badge"><i class="fa-solid fa-thumbtack" aria-hidden="true"></i> Fijado</x-ui.badge>@endif
                    </header>
                    <x-ui.badge variant="info" class="social-post-segment"><i class="fa-solid fa-users" aria-hidden="true"></i>
                        @if(!$post->sede_id && !$post->nivel_id && !$post->grado_id && !$post->seccion_id)
                            Institución completa
                        @else
                            {{ collect([$post->sede?->nombre, $post->nivel?->nombre, $post->grado?->nombre, $post->seccion?->nombre])->filter()->join(' · ') }}
                        @endif
                    </x-ui.badge>
                    <h2>{{ $post->titulo }}</h2>
                    <div class="social-post-content">{!! $post->contenido_seguro !!}</div>
                    @if($post->permite_comentarios)<footer class="social-post-footer"><i class="fa-regular fa-message"></i> Comentarios habilitados</footer>@endif
                </article>
            @empty
                <x-ui.empty-state title="Aún no hay comunicados para esta segmentación" description="Prueba otro filtro o publica la primera noticia para la comunidad." icon="fa-regular fa-newspaper">
                    <x-slot:actions>
                        @if($can_publish)
                            <button class="btn btn-outline-primary" type="button" data-open-publication><i class="fa-solid fa-plus me-2"></i>Publicar comunicado</button>
                        @endif
                    </x-slot:actions>
                </x-ui.empty-state>
            @endforelse
        </div>
        @if($posts->hasPages())<div class="social-pagination">{{ $posts->links() }}</div>@endif
    </section>

    @if($can_publish)
        <div class="modal fade" id="publicationModal" tabindex="-1" aria-labelledby="publicationTitle" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content record-modal">
                <div class="modal-header record-modal-header"><div><span class="section-kicker">VOZ DE LA COMUNIDAD</span><h2 class="modal-title" id="publicationTitle">Nuevo comunicado</h2><p class="mb-0">El contenido se limpia en servidor antes de mostrarse en el feed.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                <form data-publication-form data-endpoint="{{ $publishUrl }}" novalidate>
                    <div class="modal-body">
                        <label class="form-field mb-3"><span>Título *</span><input class="form-control" name="titulo" maxlength="180" required><span class="invalid-feedback"></span></label>
                        <label class="form-field mb-3"><span>Contenido *</span><textarea class="form-control social-content-editor" name="contenido_html" rows="7" maxlength="30000" placeholder="Escribe el comunicado. Puedes usar párrafos, listas, negrita y enlaces seguros." required></textarea><small class="form-hint">Se conservan párrafos, listas, énfasis y enlaces HTTP/HTTPS; scripts y atributos se descartan.</small><span class="invalid-feedback"></span></label>
                        <div class="social-segment-box"><div><span class="section-kicker">AUDIENCIA</span><strong>Elige el alcance del comunicado</strong><small>Sin segmentación, la publicación se muestra a toda la institución.</small></div>
                            <div class="form-grid form-grid-2 mt-3">
                                <label class="form-field"><span>Sede</span><select class="form-select" name="sede_id"><option value="">Toda la institución</option>@foreach($sedes as $option)<option value="{{ $option->id }}">{{ $option->nombre }}</option>@endforeach</select></label>
                                <label class="form-field"><span>Nivel</span><select class="form-select" name="nivel_id"><option value="">Todos los niveles</option>@foreach($niveles as $option)<option value="{{ $option->id }}" data-sede="{{ $option->sede_id }}">{{ $option->sede?->nombre }} · {{ $option->nombre }}</option>@endforeach</select></label>
                                <label class="form-field"><span>Grado</span><select class="form-select" name="grado_id"><option value="">Todos los grados</option>@foreach($grados as $option)<option value="{{ $option->id }}" data-nivel="{{ $option->nivel_id }}">{{ $option->nivel?->nombre }} · {{ $option->nombre }}</option>@endforeach</select></label>
                                <label class="form-field"><span>Sección</span><select class="form-select" name="seccion_id"><option value="">Todas las secciones</option>@foreach($secciones as $option)<option value="{{ $option->id }}" data-grado="{{ $option->grado_id }}">{{ $option->grado?->nombre }} · {{ $option->nombre }}</option>@endforeach</select></label>
                            </div>
                        </div>
                        <div class="social-publication-options"><label class="form-check"><input class="form-check-input" type="checkbox" name="fijado" value="1"><span class="form-check-label">Fijar al inicio del feed</span></label><label class="form-check"><input class="form-check-input" type="checkbox" name="permite_comentarios" value="1"><span class="form-check-label">Habilitar comentarios</span></label></div>
                    </div>
                    <div class="modal-footer record-modal-footer"><span class="modal-footnote"><i class="fa-solid fa-shield-halved"></i> Publicación auditada por autor y fecha.</span><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-primary app-primary-button" data-publish-submit><i class="fa-solid fa-paper-plane me-2"></i>Publicar</button></div>
                </form>
            </div></div>
        </div>
    @endif
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/ui-treasury-social.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/social/communications.js') }}" defer></script>
@endpush
