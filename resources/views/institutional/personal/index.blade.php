@extends('layouts.app')

@section('title', 'Talento humano')

@section('content')
    @php
        $activeStaff = $personal->where('estado_laboral', 'activo')->count();
        $leaveStaff = $personal->where('estado_laboral', 'licencia')->count();
        $closedStaff = $personal->where('estado_laboral', 'cesado')->count();
    @endphp
    <div class="institutional-module" data-personal-module data-resource-base="{{ $resourceBase }}" data-current-user-id="{{ auth()->id() }}">
        <header class="institutional-page-header">
            <div>
                <div class="eyebrow"><span class="eyebrow-line"></span> ADMINISTRATIVA <span class="eyebrow-dot">·</span> PERSONAS</div>
                <h1>Talento humano</h1>
                <p class="heading-subtitle">Una ficha para cada colaborador, su acceso institucional y trayectoria profesional.</p>
            </div>
            <button class="btn btn-primary institutional-primary-button" type="button" data-personal-create>
                <i class="fa-solid fa-user-plus"></i><span>Nuevo colaborador</span>
            </button>
        </header>

        <section class="institutional-stat-grid" aria-label="Resumen de personal">
            <article class="institutional-stat-card"><span class="stat-card-icon tone-indigo"><i class="fa-solid fa-people-group"></i></span><div><small>COLABORADORES</small><strong data-personal-total>{{ $personal->count() }}</strong></div></article>
            <article class="institutional-stat-card"><span class="stat-card-icon tone-emerald"><i class="fa-solid fa-circle-check"></i></span><div><small>ACTIVOS</small><strong data-personal-active>{{ $activeStaff }}</strong></div></article>
            <article class="institutional-stat-card"><span class="stat-card-icon tone-amber"><i class="fa-regular fa-clock"></i></span><div><small>EN LICENCIA</small><strong>{{ $leaveStaff }}</strong></div></article>
            <article class="institutional-stat-card"><span class="stat-card-icon tone-slate"><i class="fa-solid fa-user-minus"></i></span><div><small>CESADOS</small><strong>{{ $closedStaff }}</strong></div></article>
        </section>

        <section class="institutional-card data-table-card">
            <div class="institutional-card-heading table-card-heading personal-table-heading">
                <span class="institutional-card-icon"><i class="fa-solid fa-address-book"></i></span>
                <div><h2>Directorio institucional</h2><p>Acceso y datos laborales aislados a {{ $institucion?->nombre_comercial ?? 'la institución activa' }}.</p></div>
            </div>
            <div class="personal-filter-bar" aria-label="Filtros de personal">
                <label><span>Sede</span><select class="form-select form-select-sm" data-filter-sede><option value="">Todas las sedes</option>@foreach($sedes as $sedeOpcion)<option value="{{ $sedeOpcion->nombre }}">{{ $sedeOpcion->nombre }}</option>@endforeach</select></label>
                <label><span>Rol</span><select class="form-select form-select-sm" data-filter-role><option value="">Todos los roles</option>@foreach($roles as $roleOpcion)<option value="{{ str($roleOpcion->name)->replace('_', ' ')->title() }}">{{ str($roleOpcion->name)->replace('_', ' ')->title() }}</option>@endforeach</select></label>
                <label><span>Estado laboral</span><select class="form-select form-select-sm" data-filter-state><option value="">Todos los estados</option><option value="Activo">Activo</option><option value="Licencia">Licencia</option><option value="Cesado">Cesado</option></select></label>
            </div>
            <div class="table-responsive institutional-table-wrap">
                <table class="table align-middle institutional-table personal-table" id="personalTable" data-personal-table>
                    <thead><tr><th>Código</th><th>Colaborador</th><th>Sede</th><th>Rol</th><th>Cargo</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                    <tbody>
                        @foreach($personal as $staff)
                            @php
                                $staffRole = $staff->user?->roles->first();
                                $staffRoleLabel = $staffRole ? str($staffRole->name)->replace('_', ' ')->title()->toString() : 'Sin rol';
                                $staffStateLabel = str($staff->estado_laboral)->title()->toString();
                            @endphp
                            <tr data-personal-id="{{ $staff->id }}">
                                <td data-order="{{ $staff->codigo_empleado }}"><span class="table-code">{{ $staff->codigo_empleado }}</span></td>
                                <td><div class="personal-identity"><span class="personal-avatar">{{ mb_strtoupper(mb_substr($staff->user?->nombres ?? '?', 0, 1).mb_substr($staff->user?->apellido_paterno ?? '', 0, 1)) }}</span><div><div class="table-primary-copy">{{ $staff->user?->name }}</div><div class="table-secondary-copy">{{ $staff->user?->email }} · {{ $staff->user?->tipo_documento }} {{ $staff->user?->numero_documento }}</div></div></div></td>
                                <td>{{ $staff->sede?->nombre }}</td>
                                <td><span class="role-label">{{ $staffRoleLabel }}</span></td>
                                <td><div class="table-primary-copy">{{ $staff->cargo }}</div><div class="table-secondary-copy">{{ $staff->tipo_contrato === 'planilla' ? 'Planilla' : ($staff->tipo_contrato === 'locacion' ? 'Locación de servicios' : 'Jornada parcial') }}</div></td>
                                <td><span class="badge staff-state-badge state-{{ $staff->estado_laboral }}">{{ $staffStateLabel }}</span></td>
                                <td class="text-end"><div class="table-row-actions"><button class="table-action-button" type="button" data-personal-training="{{ $staff->id }}" aria-label="Capacitaciones de {{ $staff->user?->name }}" title="Capacitaciones"><i class="fa-solid fa-award"></i></button><button class="table-action-button" type="button" data-personal-edit="{{ $staff->id }}" aria-label="Editar {{ $staff->user?->name }}" title="Editar"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-personal-delete="{{ $staff->id }}" data-personal-name="{{ $staff->user?->name }}" @disabled((int) $staff->user_id === (int) auth()->id()) aria-label="Archivar {{ $staff->user?->name }}" title="{{ (int) $staff->user_id === (int) auth()->id() ? 'No puedes archivar tu propia cuenta' : 'Archivar' }}"><i class="fa-regular fa-trash-can"></i></button></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        </div>

    <div class="modal fade" id="personalModal" tabindex="-1" aria-labelledby="personalModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl"><div class="modal-content institutional-modal">
            <div class="modal-header institutional-modal-header"><div><span class="section-kicker">CUENTA Y FICHA LABORAL</span><h2 class="modal-title" id="personalModalTitle">Nuevo colaborador</h2><p>El acceso, la sede y el cargo se guardan como una sola operación.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <form data-personal-form novalidate>
                @csrf
                <input type="hidden" name="_method" value="POST" data-personal-method>
                <div class="modal-body institutional-modal-body personal-form-body">
                    <div class="personal-form-section"><div class="form-section-heading"><span>01</span><div><strong>Cuenta de acceso</strong><small>Identidad, contacto y credenciales iniciales</small></div></div><div class="row g-3">
                        <div class="col-12 col-md-3"><label class="form-label" for="staff_document_type">Documento</label><select class="form-select" id="staff_document_type" name="tipo_documento" data-error-for="tipo_documento"><option value="DNI">DNI</option><option value="CE">Carné de extranjería</option><option value="PASAPORTE">Pasaporte</option></select><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-3"><label class="form-label" for="staff_document_number">Número de documento <span class="required-mark">*</span></label><input class="form-control" id="staff_document_number" name="numero_documento" maxlength="20" required data-error-for="numero_documento"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-3"><label class="form-label" for="staff_first_names">Nombres <span class="required-mark">*</span></label><input class="form-control" id="staff_first_names" name="nombres" maxlength="100" required data-error-for="nombres"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-3"><label class="form-label" for="staff_last_name">Apellido paterno <span class="required-mark">*</span></label><input class="form-control" id="staff_last_name" name="apellido_paterno" maxlength="80" required data-error-for="apellido_paterno"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-3"><label class="form-label" for="staff_second_last_name">Apellido materno</label><input class="form-control" id="staff_second_last_name" name="apellido_materno" maxlength="80" data-error-for="apellido_materno"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-4"><label class="form-label" for="staff_email">Correo institucional <span class="required-mark">*</span></label><input class="form-control" id="staff_email" type="email" name="email" maxlength="255" required data-error-for="email"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-2"><label class="form-label" for="staff_phone">Teléfono móvil</label><input class="form-control" id="staff_phone" name="telefono_movil" maxlength="20" data-error-for="telefono_movil"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-3"><label class="form-label" for="staff_password">Contraseña inicial <span class="required-mark" data-password-required>*</span></label><input class="form-control" id="staff_password" type="password" name="password_inicial" minlength="10" autocomplete="new-password" data-error-for="password_inicial"><div class="form-text">Mínimo 10 caracteres; al editar, déjala vacía para conservarla.</div><div class="invalid-feedback"></div></div>
                    </div></div>
                    <div class="personal-form-section"><div class="form-section-heading"><span>02</span><div><strong>Vinculación laboral</strong><small>La sede y el rol deben pertenecer a la institución activa</small></div></div><div class="row g-3">
                        <div class="col-12 col-md-4"><label class="form-label" for="staff_sede">Sede <span class="required-mark">*</span></label><select class="form-select" id="staff_sede" name="sede_id" required data-error-for="sede_id"><option value="">Selecciona una sede</option>@foreach($sedes as $sedeOpcion)<option value="{{ $sedeOpcion->id }}">{{ $sedeOpcion->nombre }}</option>@endforeach</select><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-4"><label class="form-label" for="staff_role">Rol de acceso <span class="required-mark">*</span></label><select class="form-select" id="staff_role" name="role_id" required data-error-for="role_id"><option value="">Selecciona un rol</option>@foreach($roles as $roleOpcion)<option value="{{ $roleOpcion->id }}">{{ str($roleOpcion->name)->replace('_', ' ')->title() }}</option>@endforeach</select><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-4"><label class="form-label" for="staff_code">Código de empleado <span class="required-mark">*</span></label><input class="form-control" id="staff_code" name="codigo_empleado" maxlength="30" required data-error-for="codigo_empleado"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-4"><label class="form-label" for="staff_position">Cargo <span class="required-mark">*</span></label><input class="form-control" id="staff_position" name="cargo" maxlength="100" required data-error-for="cargo"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-4"><label class="form-label" for="staff_specialty">Especialidad pedagógica</label><input class="form-control" id="staff_specialty" name="especialidad_pedagogica" maxlength="150" data-error-for="especialidad_pedagogica"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-4"><label class="form-label" for="staff_license_number">Número de colegiatura</label><input class="form-control" id="staff_license_number" name="numero_colegiatura" maxlength="30" data-error-for="numero_colegiatura"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-4"><label class="form-label" for="staff_contract">Tipo de contrato <span class="required-mark">*</span></label><select class="form-select" id="staff_contract" name="tipo_contrato" required data-error-for="tipo_contrato"><option value="planilla">Planilla</option><option value="locacion">Locación de servicios</option><option value="parcial">Jornada parcial</option></select><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-4"><label class="form-label" for="staff_start_date">Fecha de ingreso <span class="required-mark">*</span></label><input class="form-control" id="staff_start_date" type="date" name="fecha_ingreso" required data-error-for="fecha_ingreso"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-4"><label class="form-label" for="staff_state">Estado laboral <span class="required-mark">*</span></label><select class="form-select" id="staff_state" name="estado_laboral" required data-error-for="estado_laboral"><option value="activo">Activo</option><option value="licencia">Licencia</option><option value="cesado">Cesado</option></select><div class="invalid-feedback"></div></div>
                    </div></div>
                    <details class="medical-details"><summary><i class="fa-solid fa-shield-heart"></i> Datos de emergencia de acceso restringido</summary><div class="row g-3 pt-3">
                        <div class="col-12 col-md-6"><label class="form-label" for="staff_medical_alerts">Alergias o alertas médicas</label><textarea class="form-control" id="staff_medical_alerts" rows="2" name="ficha_medica_json[alergias]" data-error-for="ficha_medica_json.alergias"></textarea><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-2"><label class="form-label" for="staff_blood_type">Grupo sanguíneo</label><input class="form-control" id="staff_blood_type" name="ficha_medica_json[grupo_sanguineo]" maxlength="10" data-error-for="ficha_medica_json.grupo_sanguineo"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-2"><label class="form-label" for="staff_emergency_contact">Contacto emergencia</label><input class="form-control" id="staff_emergency_contact" name="ficha_medica_json[contacto_emergencia]" maxlength="120" data-error-for="ficha_medica_json.contacto_emergencia"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-2"><label class="form-label" for="staff_emergency_phone">Teléfono</label><input class="form-control" id="staff_emergency_phone" name="ficha_medica_json[telefono_emergencia]" maxlength="20" data-error-for="ficha_medica_json.telefono_emergencia"><div class="invalid-feedback"></div></div>
                    </div></details>
                </div>
                <div class="modal-footer institutional-modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary institutional-save-button" type="submit" data-personal-submit><i class="fa-solid fa-check"></i><span>Crear colaborador</span></button></div>
            </form>
        </div></div>
    </div>

    <div class="modal fade" id="trainingModal" tabindex="-1" aria-labelledby="trainingModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content institutional-modal">
            <div class="modal-header institutional-modal-header"><div><span class="section-kicker">DESARROLLO PROFESIONAL</span><h2 class="modal-title" id="trainingModalTitle">Capacitaciones</h2><p data-training-person-name>Historial de formación del colaborador.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body institutional-modal-body"><div class="training-list" data-training-list><div class="table-loading-cell"><i class="fa-solid fa-spinner fa-spin"></i> Cargando historial...</div></div>
                <form class="training-entry-form" data-training-form novalidate><div class="form-section-heading"><span>+</span><div><strong>Agregar capacitación</strong><small>Certificado opcional en PDF o imagen, hasta 5 MB</small></div></div><div class="row g-3">
                        <div class="col-12 col-md-7"><label class="form-label" for="training_title">Título <span class="required-mark">*</span></label><input class="form-control" id="training_title" name="titulo" maxlength="180" required data-error-for="titulo"><div class="invalid-feedback"></div></div>
                    <div class="col-12 col-md-5"><label class="form-label" for="training_issuer">Institución emisora</label><input class="form-control" id="training_issuer" name="institucion_emisora" maxlength="180" data-error-for="institucion_emisora"><div class="invalid-feedback"></div></div>
                    <div class="col-12 col-md-4"><label class="form-label" for="training_hours">Horas lectivas</label><input class="form-control" id="training_hours" type="number" name="horas_lectivas" min="0" max="65535" data-error-for="horas_lectivas"><div class="invalid-feedback"></div></div>
                    <div class="col-12 col-md-4"><label class="form-label" for="training_date">Fecha de obtención</label><input class="form-control" id="training_date" type="date" name="fecha_obtencion" data-error-for="fecha_obtencion"><div class="invalid-feedback"></div></div>
                    <div class="col-12 col-md-4"><label class="form-label" for="training_certificate">Certificado</label><input class="form-control" id="training_certificate" type="file" name="certificado" accept=".pdf,image/png,image/jpeg,image/webp" data-error-for="certificado"><div class="invalid-feedback"></div></div>
                </div><div class="text-end pt-3"><button class="btn btn-primary institutional-save-button" type="submit" data-training-submit><i class="fa-solid fa-plus"></i><span>Agregar registro</span></button></div></form>
            </div>
        </div></div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables.net-bs5/2.3.8/css/dataTables.bootstrap5.min.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}" defer></script>
    <script src="{{ asset('vendor/datatables.net/2.3.8/js/dataTables.min.js') }}" defer></script>
    <script src="{{ asset('vendor/datatables.net-bs5/2.3.8/js/dataTables.bootstrap5.min.js') }}" defer></script>
    <script src="{{ asset('js/institutional/personal.js') }}" defer></script>
@endpush
