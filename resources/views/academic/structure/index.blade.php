@extends('layouts.app')

@section('title', 'Estructura EBR')

@section('content')
    @php
        $nivelCount = $niveles->count();
        $gradoCount = $niveles->sum(fn ($nivel) => $nivel->grados->count());
    @endphp
    <div class="academic-page" data-academic-structure data-resource-base="{{ $resourceBase }}">
        <header class="institutional-page-header academic-page-header">
            <div>
                <div class="eyebrow"><span class="eyebrow-line"></span> ACADÉMICA <span class="eyebrow-dot">·</span> ORGANIZACIÓN EBR</div>
                <h1>Estructura educativa</h1>
                <p class="heading-subtitle">Configura niveles, códigos modulares y grados de <strong>{{ $sede?->nombre }}</strong>.</p>
            </div>
            <button class="btn btn-primary institutional-primary-button" type="button" data-level-create><i class="fa-solid fa-plus"></i><span>Agregar nivel</span></button>
        </header>

        <section class="institutional-stat-grid academic-stat-grid" aria-label="Resumen de estructura">
            <article class="institutional-stat-card"><span class="stat-card-icon tone-indigo"><i class="fa-solid fa-layer-group"></i></span><div><small>NIVELES</small><strong data-level-count>{{ $nivelCount }}</strong></div></article>
            <article class="institutional-stat-card"><span class="stat-card-icon tone-emerald"><i class="fa-solid fa-list-ol"></i></span><div><small>GRADOS</small><strong data-grade-count>{{ $gradoCount }}</strong></div></article>
            <article class="institutional-stat-card"><span class="stat-card-icon tone-amber"><i class="fa-solid fa-spell-check"></i></span><div><small>ESCALA PRINCIPAL</small><strong class="stat-text-value">{{ $niveles->firstWhere('nombre', 'Inicial')?->tipo_calificacion ? \App\Support\SchoolLabels::value($niveles->firstWhere('nombre', 'Inicial')->tipo_calificacion) : 'Por configurar' }}</strong></div></article>
            <article class="institutional-stat-card"><span class="stat-card-icon tone-slate"><i class="fa-solid fa-barcode"></i></span><div><small>SEDE ACTIVA</small><strong class="stat-text-value">{{ $sede?->codigo_local ?? 'Sin código local' }}</strong></div></article>
        </section>

        <section class="academic-level-workspace">
            <nav class="academic-level-tabs" role="tablist" aria-label="Niveles educativos">
                @forelse($niveles as $nivel)
                    <button type="button" class="academic-level-tab {{ $loop->first ? 'is-active' : '' }}" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-level-tab="{{ $nivel->id }}">
                        <span class="academic-tab-index">0{{ $loop->iteration }}</span><span>{{ $nivel->nombre }}</span><small>{{ $nivel->grados->count() }} grados</small>
                    </button>
                @empty
                    <div class="academic-tab-empty"><i class="fa-regular fa-compass"></i><span>Agrega el primer nivel para iniciar la estructura académica.</span></div>
                @endforelse
            </nav>

            <div class="academic-level-panels">
                @foreach($niveles as $nivel)
                    <article class="institutional-card academic-level-panel {{ $loop->first ? 'is-active' : '' }}" role="tabpanel" data-level-panel="{{ $nivel->id }}">
                        <header class="academic-level-heading">
                            <div class="academic-level-heading-main"><span class="academic-level-symbol"><i class="fa-solid {{ $nivel->nombre === 'Inicial' ? 'fa-shapes' : ($nivel->nombre === 'Primaria' ? 'fa-book-open' : 'fa-graduation-cap') }}"></i></span><div><span class="section-kicker">NIVEL EDUCATIVO</span><h2>{{ $nivel->nombre }}</h2><div class="academic-level-meta"><span class="badge {{ $nivel->activo ? 'text-bg-success-subtle' : 'text-bg-secondary-subtle' }}">{{ $nivel->activo ? 'Activo' : 'Inactivo' }}</span><span><i class="fa-solid fa-barcode"></i> {{ $nivel->codigo_modular }}</span><span><i class="fa-solid fa-chart-simple"></i> {{ \App\Support\SchoolLabels::value($nivel->tipo_calificacion) }}</span></div></div></div>
                            <div class="table-row-actions"><button class="table-action-button" type="button" data-level-edit="{{ $nivel->id }}" aria-label="Editar nivel {{ $nivel->nombre }}" title="Editar nivel"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-level-delete="{{ $nivel->id }}" data-level-name="{{ $nivel->nombre }}" aria-label="Eliminar nivel {{ $nivel->nombre }}" title="Eliminar nivel"><i class="fa-regular fa-trash-can"></i></button></div>
                        </header>
                        <div class="academic-subsection-heading"><div><h3>Grados normativos</h3><p>Orden y edades referenciales para el ciclo de Educación Básica Regular.</p></div><button class="btn btn-sm btn-outline-primary" type="button" data-grade-create="{{ $nivel->id }}"><i class="fa-solid fa-plus"></i> Agregar grado</button></div>
                        <div class="table-responsive institutional-table-wrap academic-inner-table-wrap"><table class="table align-middle institutional-table academic-grade-table"><thead><tr><th>Orden</th><th>Código SIAGIE</th><th>Grado</th><th>Edad normativa</th><th class="text-end">Acciones</th></tr></thead><tbody data-grade-body="{{ $nivel->id }}">
                            @foreach($nivel->grados as $grado)
                                <tr data-grade-id="{{ $grado->id }}"><td><span class="academic-order-chip">{{ str_pad((string) $grado->orden, 2, '0', STR_PAD_LEFT) }}</span></td><td><span class="table-code">{{ $grado->codigo_siagie }}</span></td><td><span class="table-primary-copy">{{ $grado->nombre }}</span></td><td>{{ $grado->edad_normativa }} años</td><td class="text-end"><div class="table-row-actions"><button class="table-action-button" type="button" data-grade-edit="{{ $grado->id }}" data-grade-level="{{ $nivel->id }}" aria-label="Editar {{ $grado->nombre }}" title="Editar"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-grade-delete="{{ $grado->id }}" data-grade-level="{{ $nivel->id }}" data-grade-name="{{ $grado->nombre }}" aria-label="Eliminar {{ $grado->nombre }}" title="Eliminar"><i class="fa-regular fa-trash-can"></i></button></div></td></tr>
                            @endforeach
                        </tbody></table></div>
                        @if($nivel->grados->isEmpty())<div class="academic-empty-inline"><i class="fa-regular fa-folder-open"></i><span>Este nivel todavía no tiene grados definidos.</span></div>@endif
                    </article>
                @endforeach
            </div>
        </section>
    </div>

    <div class="modal fade" id="levelModal" tabindex="-1" aria-labelledby="levelModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content institutional-modal">
        <div class="modal-header institutional-modal-header"><div><span class="section-kicker">CATÁLOGO DE SEDE</span><h2 class="modal-title" id="levelModalTitle">Agregar nivel</h2><p>El código modular identifica el servicio educativo ante el Minedu.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <form data-level-form novalidate>@csrf<input type="hidden" name="_method" value="POST" data-form-method><div class="modal-body institutional-modal-body"><div class="row g-3">
            <div class="col-12"><label class="form-label" for="level_name">Nivel <span class="required-mark">*</span></label><select class="form-select" id="level_name" name="nombre" required data-error-for="nombre"><option value="Inicial">Inicial</option><option value="Primaria">Primaria</option><option value="Secundaria">Secundaria</option></select><div class="invalid-feedback"></div></div>
            <div class="col-12 col-md-7"><label class="form-label" for="level_modular_code">Código modular demo <span class="required-mark">*</span></label><input class="form-control" id="level_modular_code" name="codigo_modular" maxlength="15" required data-error-for="codigo_modular"><div class="form-text">Registra aquí el código asignado oficialmente a la sede.</div><div class="invalid-feedback"></div></div>
            <div class="col-12 col-md-5"><label class="form-label" for="level_scale">Tipo de calificación <span class="required-mark">*</span></label><select class="form-select" id="level_scale" name="tipo_calificacion" required data-error-for="tipo_calificacion"><option value="literal">Literal</option><option value="vigesimal">Vigesimal</option><option value="mixto">Mixto</option></select><div class="invalid-feedback"></div></div>
            <div class="col-12"><label class="form-check form-switch academic-active-switch"><input class="form-check-input" type="checkbox" name="activo" value="1" checked><span class="form-check-label">Nivel activo</span></label></div>
        </div></div><div class="modal-footer institutional-modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary institutional-save-button" type="submit" data-submit><i class="fa-solid fa-check"></i><span>Guardar nivel</span></button></div></form>
    </div></div></div>

    <div class="modal fade" id="gradeModal" tabindex="-1" aria-labelledby="gradeModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content institutional-modal">
        <div class="modal-header institutional-modal-header"><div><span class="section-kicker">GRADO NORMATIVO</span><h2 class="modal-title" id="gradeModalTitle">Agregar grado</h2><p data-grade-level-label>Define el código SIAGIE, orden y edad de referencia.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <form data-grade-form novalidate>@csrf<input type="hidden" name="_method" value="POST" data-form-method><div class="modal-body institutional-modal-body"><div class="row g-3">
            <div class="col-12"><label class="form-label" for="grade_name">Nombre del grado <span class="required-mark">*</span></label><input class="form-control" id="grade_name" name="nombre" maxlength="80" required placeholder="Ej. 3 Años o 1° Primaria" data-error-for="nombre"><div class="invalid-feedback"></div></div>
            <div class="col-12 col-md-5"><label class="form-label" for="grade_code">Código SIAGIE <span class="required-mark">*</span></label><input class="form-control" id="grade_code" name="codigo_siagie" maxlength="10" required data-error-for="codigo_siagie"><div class="invalid-feedback"></div></div>
            <div class="col-6 col-md-3"><label class="form-label" for="grade_order">Orden <span class="required-mark">*</span></label><input class="form-control" id="grade_order" type="number" min="1" max="255" name="orden" required data-error-for="orden"><div class="invalid-feedback"></div></div>
            <div class="col-6 col-md-4"><label class="form-label" for="grade_age">Edad normativa <span class="required-mark">*</span></label><div class="input-group"><input class="form-control" id="grade_age" type="number" min="3" max="18" name="edad_normativa" required data-error-for="edad_normativa"><span class="input-group-text">años</span></div><div class="invalid-feedback"></div></div>
        </div></div><div class="modal-footer institutional-modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary institutional-save-button" type="submit" data-submit><i class="fa-solid fa-check"></i><span>Guardar grado</span></button></div></form>
    </div></div></div>
@endsection

@push('scripts')
    <script src="{{ asset('js/academic/structure.js') }}" defer></script>
@endpush
