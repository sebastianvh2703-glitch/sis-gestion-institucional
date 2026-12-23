@extends('layouts.app')

@section('title', 'Estudiantes y familias')

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables.net-bs5/2.3.8/css/dataTables.bootstrap5.min.css') }}">
@endpush

@section('content')
    <div class="module-heading">
        <div>
            <div class="eyebrow"><span class="eyebrow-line"></span> ADMINISTRATIVA <span class="eyebrow-dot">·</span> REGISTROS ESCOLARES</div>
            <h1>Estudiantes <span class="heading-ampersand">&</span> familias</h1>
            <p>Una ficha completa para acompañar cada trayectoria escolar.</p>
        </div>
        <button class="btn btn-primary app-primary-button" type="button" data-student-create><i class="fa-solid fa-plus me-2"></i>Nuevo estudiante</button>
    </div>

    <section class="module-summary-strip">
        <div><span class="summary-symbol summary-indigo"><i class="fa-solid fa-children"></i></span><span><small>FICHAS REGISTRADAS</small><strong>{{ number_format($students->count()) }}</strong></span></div>
        <div><span class="summary-symbol summary-green"><i class="fa-solid fa-circle-check"></i></span><span><small>ESTUDIANTES ACTIVOS</small><strong>{{ number_format($students->where('estado_general', 'activo')->count()) }}</strong></span></div>
        <div><span class="summary-symbol summary-gold"><i class="fa-solid fa-calendar-days"></i></span><span><small>AÑO ESCOLAR</small><strong>{{ $anio_escolar?->anio ?? 'Sin activar' }}</strong></span></div>
        <div class="summary-context"><i class="fa-solid fa-location-dot"></i> {{ $sede?->nombre ?? 'Sin sede activa' }}</div>
    </section>

    <section class="records-panel">
        <div class="records-toolbar">
            <div><span class="section-kicker">PADRÓN INSTITUCIONAL</span><h2>Directorio de estudiantes</h2></div>
            <label class="records-filter"><i class="fa-solid fa-filter"></i><span class="visually-hidden">Filtrar por estado</span>
                <select class="form-select" data-student-state-filter>
                    <option value="">Todos los estados</option>
                    <option value="activo">Activo</option><option value="retirado">Retirado</option><option value="trasladado">Trasladado</option><option value="egresado">Egresado</option>
                </select>
            </label>
        </div>
        <div class="table-responsive records-table-wrap">
            <table class="table records-table align-middle" id="studentsTable">
                <thead><tr><th>Estudiante</th><th>Familia</th><th>Matrícula {{ $anio_escolar?->anio }}</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @foreach($students as $student)
                        @php($enrollment = $student->matriculas->first())
                        <tr data-state="{{ $student->estado_general }}">
                            <td><div class="person-cell"><span class="person-avatar">{{ mb_strtoupper(mb_substr($student->nombres, 0, 1).mb_substr($student->apellido_paterno, 0, 1)) }}</span><span><strong>{{ trim($student->nombres.' '.$student->apellido_paterno.' '.$student->apellido_materno) }}</strong><small>{{ $student->fecha_nacimiento?->age }} años · {{ $student->sexo === 'F' ? 'Femenino' : 'Masculino' }}</small><small>{{ $student->tipo_documento }} {{ $student->numero_documento }} · SIAGIE {{ $student->codigo_estudiante_siagie ?: 'pendiente' }}</small></span></div></td>
                            <td><span class="family-count"><i class="fa-solid fa-user-group"></i>{{ $student->apoderados_count }} apoderado(s)</span></td>
                            <td>@if($enrollment)<span class="cell-primary">{{ $enrollment->seccion?->grado?->nivel?->nombre }} · {{ $enrollment->seccion?->grado?->nombre }}</span><small class="cell-muted">Sección {{ $enrollment->seccion?->nombre }} · {{ \App\Support\SchoolLabels::value($enrollment->estado) }}</small>@else<span class="cell-muted">Sin matrícula para el año activo</span>@endif</td>
                            <td><span class="status-badge status-{{ $student->estado_general }}"><i class="fa-solid fa-circle"></i>{{ \App\Support\SchoolLabels::value($student->estado_general) }}</span></td>
                            <td><div class="row-actions"><button class="table-action" type="button" title="Editar ficha" aria-label="Editar ficha" data-student-edit data-endpoint="{{ $resourceBase }}/{{ $student->id }}"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action action-danger" type="button" title="Archivar ficha" aria-label="Archivar ficha" data-student-delete data-endpoint="{{ $resourceBase }}/{{ $student->id }}" data-name="{{ trim($student->nombres.' '.$student->apellido_paterno) }}"><i class="fa-regular fa-trash-can"></i></button></div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="modal fade" id="studentModal" tabindex="-1" aria-labelledby="studentModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content record-modal">
                <div class="modal-header record-modal-header"><div><span class="section-kicker">FICHA ESTUDIANTIL</span><h2 class="modal-title" id="studentModalTitle">Nuevo estudiante</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                <form data-student-form data-resource-base="{{ $resourceBase }}" novalidate>
                    <div class="modal-body">
                        <ul class="nav nav-pills record-tabs" role="tablist">
                            <li class="nav-item"><button class="nav-link active" type="button" data-bs-toggle="pill" data-bs-target="#studentTabPersonal"><span>01</span> Datos personales</button></li>
                            <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="pill" data-bs-target="#studentTabHealth"><span>02</span> Ficha médica / NEE</button></li>
                            <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="pill" data-bs-target="#studentTabGuardians"><span>03</span> Apoderados vinculados</button></li>
                        </ul>
                        <div class="tab-content pt-4">
                            <div class="tab-pane fade show active" id="studentTabPersonal">
                                <div class="form-section-heading"><span>Identidad</span><small>Los campos con * son obligatorios.</small></div>
                                <div class="form-grid form-grid-3">
                                    <label class="form-field"><span>Tipo de documento *</span><select class="form-select" name="tipo_documento"><option value="DNI">DNI</option><option value="CE">Carné de extranjería</option><option value="PASAPORTE">Pasaporte</option></select><span class="invalid-feedback"></span></label>
                                    <label class="form-field"><span>Número de documento *</span><input class="form-control" name="numero_documento" maxlength="20" autocomplete="off"><span class="invalid-feedback"></span></label>
                                    <label class="form-field"><span>Código SIAGIE</span><input class="form-control" name="codigo_estudiante_siagie" maxlength="20"><span class="invalid-feedback"></span></label>
                                    <label class="form-field"><span>Nombres *</span><input class="form-control" name="nombres" maxlength="120"><span class="invalid-feedback"></span></label>
                                    <label class="form-field"><span>Apellido paterno *</span><input class="form-control" name="apellido_paterno" maxlength="80"><span class="invalid-feedback"></span></label>
                                    <label class="form-field"><span>Apellido materno</span><input class="form-control" name="apellido_materno" maxlength="80"><span class="invalid-feedback"></span></label>
                                    <label class="form-field"><span>Fecha de nacimiento *</span><input class="form-control" type="date" name="fecha_nacimiento"><span class="invalid-feedback"></span></label>
                                    <label class="form-field"><span>Sexo *</span><select class="form-select" name="sexo"><option value="F">Femenino</option><option value="M">Masculino</option></select><span class="invalid-feedback"></span></label>
                                    <label class="form-field"><span>Estado general *</span><select class="form-select" name="estado_general"><option value="activo">Activo</option><option value="retirado">Retirado</option><option value="trasladado">Trasladado</option><option value="egresado">Egresado</option></select><span class="invalid-feedback"></span></label>
                                    <label class="form-field"><span>Lengua materna</span><input class="form-control" name="lengua_materna" maxlength="80" value="Castellano"><span class="invalid-feedback"></span></label>
                                    <label class="form-field"><span>Religión</span><input class="form-control" name="religion" maxlength="80"><span class="invalid-feedback"></span></label>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="studentTabHealth">
                                <div class="medical-note"><i class="fa-solid fa-lock"></i><span>Información sensible. Solo se comparte con personal autorizado para el cuidado del estudiante.</span></div>
                                <div class="form-grid form-grid-2 mt-3">
                                    <label class="form-field"><span>Alergias</span><textarea class="form-control" name="ficha_medica_json[alergias]" rows="2" maxlength="2000"></textarea><span class="invalid-feedback"></span></label>
                                    <label class="form-field"><span>Observaciones médicas</span><textarea class="form-control" name="ficha_medica_json[observaciones]" rows="2" maxlength="2000"></textarea><span class="invalid-feedback"></span></label>
                                    <label class="form-field"><span>Grupo sanguíneo</span><select class="form-select" name="ficha_medica_json[grupo_sanguineo]"><option value="">Sin dato</option>@foreach(['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'] as $bloodType)<option value="{{ $bloodType }}">{{ $bloodType }}</option>@endforeach</select><span class="invalid-feedback"></span></label>
                                    <label class="form-field"><span>Seguro médico</span><input class="form-control" name="ficha_medica_json[seguro_medico]" maxlength="120" placeholder="SIS, EsSalud, privado..."><span class="invalid-feedback"></span></label>
                                    <label class="form-check medical-check"><input class="form-check-input" type="checkbox" name="tiene_discapacidad" value="1"><span class="form-check-label">Tiene discapacidad registrada</span></label>
                                    <label class="form-field form-field-wide"><span>Detalle NEE y apoyos acordados</span><textarea class="form-control" name="detalle_nee" rows="3" maxlength="10000" placeholder="Describe necesidades educativas, adaptaciones y apoyos pertinentes."></textarea><span class="invalid-feedback"></span></label>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="studentTabGuardians">
                                <div class="guardians-intro"><div><strong>Red de cuidado</strong><small>Vincula apoderados existentes o crea una cuenta familiar nueva.</small></div><button type="button" class="btn btn-outline-primary btn-sm" data-guardian-add><i class="fa-solid fa-plus me-1"></i>Agregar apoderado</button></div>
                                <div class="guardian-list" data-guardian-list></div>
                                <div class="invalid-feedback d-block" data-guardian-error hidden></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer record-modal-footer"><span class="modal-footnote"><i class="fa-solid fa-shield-halved"></i> Los datos quedan aislados en {{ $institucion?->nombre_comercial }}.</span><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-primary app-primary-button" data-submit-button><i class="fa-solid fa-check me-2"></i>Guardar ficha</button></div>
                </form>
            </div>
        </div>
    </div>

    <template id="guardianTemplate">
        <article class="guardian-card" data-guardian-card>
            <div class="guardian-card-head"><div><span class="guardian-number">FAMILIAR</span><strong data-guardian-title>Vínculo</strong></div><button type="button" class="table-action action-danger" aria-label="Quitar apoderado" data-guardian-remove><i class="fa-solid fa-xmark"></i></button></div>
            <div class="form-grid form-grid-2 guardian-mode-row">
                <label class="form-field"><span>Apoderado *</span><select class="form-select" data-guardian-mode><option value="existing">Asociar existente</option><option value="new">Crear apoderado</option></select></label>
                <label class="form-field" data-existing-wrap><span>Persona registrada *</span><select class="form-select" data-guardian-id><option value="">Selecciona apoderado</option>@foreach($guardians as $guardian)<option value="{{ $guardian->id }}">{{ $guardian->apellido_paterno }} {{ $guardian->apellido_materno }} {{ $guardian->nombres }} · {{ $guardian->numero_documento }}</option>@endforeach</select><span class="invalid-feedback"></span></label>
            </div>
            <div class="form-grid form-grid-3 mt-3" data-new-fields hidden>
                <label class="form-field"><span>Tipo de documento *</span><select class="form-select" data-new-field="tipo_documento"><option>DNI</option><option>CE</option><option>PASAPORTE</option></select><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Número de documento *</span><input class="form-control" data-new-field="numero_documento" maxlength="20"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Correo de acceso *</span><input class="form-control" type="email" data-new-field="email" maxlength="150"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Contraseña temporal *</span><input class="form-control" type="password" data-new-field="password" minlength="10" maxlength="72" autocomplete="new-password"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Nombres *</span><input class="form-control" data-new-field="nombres" maxlength="120"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Apellido paterno *</span><input class="form-control" data-new-field="apellido_paterno" maxlength="80"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Apellido materno</span><input class="form-control" data-new-field="apellido_materno" maxlength="80"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Parentesco *</span><select class="form-select" data-new-field="parentesco_principal"><option value="madre">Madre</option><option value="padre">Padre</option><option value="tutor_legal">Tutor legal</option><option value="otro">Otro</option></select><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Teléfono principal *</span><input class="form-control" data-new-field="telefono_principal" maxlength="30"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Teléfono de emergencia</span><input class="form-control" data-new-field="telefono_emergencia" maxlength="30"></label>
                <label class="form-field"><span>Ocupación</span><input class="form-control" data-new-field="ocupacion" maxlength="120"></label>
                <label class="form-field"><span>Centro de trabajo</span><input class="form-control" data-new-field="centro_trabajo" maxlength="150"></label>
                <label class="form-field"><span>Dirección</span><input class="form-control" data-new-field="direccion" maxlength="255"></label>
            </div>
            <div class="guardian-relationship-row">
                <label class="form-field relationship-select"><span>Vínculo con estudiante *</span><select class="form-select" data-link-field="parentesco"><option value="madre">Madre</option><option value="padre">Padre</option><option value="tutor_legal">Tutor legal</option><option value="otro">Otro</option></select><span class="invalid-feedback"></span></label>
                <label class="guardian-check"><input type="checkbox" data-link-field="es_responsable_economico"><span>Responsable económico</span></label>
                <label class="guardian-check"><input type="checkbox" data-link-field="autorizado_recojo"><span>Autorizado para recojo</span></label>
                <label class="guardian-check"><input type="checkbox" data-link-field="es_contacto_emergencia"><span>Contacto de emergencia</span></label>
                <label class="guardian-check"><input type="checkbox" data-link-field="vive_con_estudiante"><span>Vive con el estudiante</span></label>
            </div>
        </article>
    </template>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net/2.3.8/js/dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net-bs5/2.3.8/js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('js/enrollment/students.js') }}" defer></script>
@endpush
