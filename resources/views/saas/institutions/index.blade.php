@extends('layouts.app')

@section('title', 'Instituciones SaaS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables.net-bs5/2.3.8/css/dataTables.bootstrap5.min.css') }}">
@endpush

@section('content')
    <div class="module-heading saas-heading">
        <div><div class="eyebrow"><span class="eyebrow-line"></span> AULACORE <span class="eyebrow-dot">·</span> CONTROL DE PLATAFORMA</div><h1>Instituciones <span class="heading-ampersand">clientes</span></h1><p>Planes, uso de cuotas y estado de servicio de cada colegio.</p></div>
        <button class="btn btn-primary app-primary-button" type="button" data-open-onboarding><i class="fa-solid fa-plus me-2"></i>Nuevo colegio</button>
    </div>

    <div class="saas-summary-row"><div><span>Instituciones registradas</span><strong>{{ count($institutions) }}</strong></div><div><span>Planes disponibles</span><strong>{{ count($plans) }}</strong></div><a href="{{ route('saas.plans.index') }}" class="btn btn-outline-primary"><i class="fa-solid fa-layer-group me-2"></i>Administrar planes</a></div>

    <section class="module-panel saas-table-panel">
        <div class="saas-table-heading"><div><span class="section-kicker">TENANTS</span><h2>Colegios y suscripciones</h2></div><span class="saas-secure-tag"><i class="fa-solid fa-lock"></i> Solo SuperAdmin</span></div>
        <div class="table-responsive"><table class="table align-middle saas-institutions-table" id="saasInstitutionsTable"><thead><tr><th>Institución</th><th>Plan / ciclo</th><th>Suscripción</th><th>Vencimiento</th><th>Uso de cuota</th><th>Operaciones</th></tr></thead><tbody>
            @foreach($institutions as $school)
                @php
                    $siteLimit = $school['limites_override_json']['max_sedes'] ?? null;
                    $studentLimit = $school['limites_override_json']['max_estudiantes'] ?? null;
                @endphp
                <tr>
                    <td><strong>{{ $school['nombre_comercial'] ?: $school['razon_social'] }}</strong><small>RUC {{ $school['ruc'] }}</small></td>
                    <td><span class="saas-plan-chip saas-plan-{{ $school['plan_id'] ? 'active' : 'none' }}">{{ $school['plan'] }}</span><small>{{ \App\Support\SchoolLabels::value($school['ciclo']) }}</small></td>
                    <td><span class="saas-subscription-state state-{{ $school['estado_suscripcion'] }}">{{ \App\Support\SchoolLabels::value($school['estado_suscripcion']) }}</span></td>
                    <td>{{ $school['fecha_fin'] ? \Illuminate\Support\Carbon::parse($school['fecha_fin'])->format('d/m/Y') : 'Sin fecha' }}</td>
                    <td><div class="saas-usage-grid"><span><small>Sedes</small><strong class="tabular-nums">{{ number_format($school['sedes']) }} <i>/</i> {{ $siteLimit ?? '∞' }}</strong></span><span><small>Estudiantes</small><strong class="tabular-nums">{{ number_format($school['estudiantes']) }} <i>/</i> {{ $studentLimit ? number_format($studentLimit) : '∞' }}</strong></span></div></td>
                    <td><div class="saas-row-actions">
                        <button class="btn btn-sm btn-light" type="button" data-edit-subscription data-id="{{ $school['id'] }}" data-name="{{ $school['nombre_comercial'] ?: $school['razon_social'] }}" data-plan="{{ $school['plan_id'] ?? '' }}" data-cycle="{{ $school['ciclo'] ?? 'mensual' }}" data-state="{{ $school['estado_suscripcion'] === 'sin_suscripcion' ? 'trial' : $school['estado_suscripcion'] }}" data-start="{{ $school['fecha_inicio'] ?? now()->toDateString() }}" data-end="{{ $school['fecha_fin'] ?? '' }}" data-overrides='{{ json_encode($school['limites_override_json'] ?? (object) [], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}'><i class="fa-solid fa-sliders me-1"></i>Suscripción</button>
                        <form method="POST" action="{{ route('saas.institutions.operate', $school['id']) }}">@csrf<button class="btn btn-sm btn-outline-primary" type="submit"><i class="fa-solid fa-arrow-right-to-bracket me-1"></i>Operar</button></form>
                    </div></td>
                </tr>
            @endforeach
        </tbody></table></div>
    </section>

    <div class="modal fade" id="onboardingModal" tabindex="-1" aria-labelledby="onboardingTitle" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content record-modal">
        <div class="modal-header record-modal-header"><div><span class="section-kicker">ALTA SAAS</span><h2 class="modal-title" id="onboardingTitle">Onboarding de colegio</h2><p class="mb-0">Una transacción crea institución, sede principal, año, plan, roles y usuario director.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <form data-onboarding-form data-endpoint="{{ $createUrl }}" novalidate><div class="modal-body">
            <div class="saas-form-section"><div class="saas-form-section-title"><span>01</span><div><strong>Institución</strong><small>Datos legales y de contacto</small></div></div><div class="form-grid form-grid-3">
                <label class="form-field"><span>RUC *</span><input class="form-control" name="ruc" maxlength="11" inputmode="numeric" required><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Razón social *</span><input class="form-control" name="razon_social" maxlength="180" required><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Nombre comercial</span><input class="form-control" name="nombre_comercial" maxlength="150"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Código modular general</span><input class="form-control" name="codigo_modular_general" maxlength="15"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Dirección fiscal</span><input class="form-control" name="direccion_fiscal" maxlength="255"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Email de contacto</span><input class="form-control" type="email" name="email_contacto" maxlength="150"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Teléfono</span><input class="form-control" name="telefono" maxlength="30"><span class="invalid-feedback"></span></label>
            </div></div>
            <div class="saas-form-section"><div class="saas-form-section-title"><span>02</span><div><strong>Sede y año inicial</strong><small>Contexto operativo de arranque</small></div></div><div class="form-grid form-grid-3">
                <label class="form-field"><span>Nombre de sede *</span><input class="form-control" name="sede_nombre" value="Sede Principal" maxlength="150" required><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Código local Minedu</span><input class="form-control" name="sede_codigo_local" maxlength="10"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>UBIGEO</span><input class="form-control" name="sede_ubigeo" maxlength="6"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Dirección de sede</span><input class="form-control" name="sede_direccion" maxlength="255"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Año escolar *</span><input class="form-control" type="number" name="anio" min="2020" max="2100" value="2027" required><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Inicio del año *</span><input class="form-control" type="date" name="anio_fecha_inicio" value="2027-01-01" required><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Fin del año *</span><input class="form-control" type="date" name="anio_fecha_fin" value="2027-12-31" required><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Plan inicial *</span><select class="form-select" name="plan_slug" required>@foreach($plans as $plan)<option value="{{ $plan['slug'] }}">{{ $plan['nombre'] }}</option>@endforeach</select><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Ciclo *</span><select class="form-select" name="ciclo"><option value="trial">Prueba · 30 días</option><option value="mensual">Mensual</option><option value="anual">Anual</option></select><span class="invalid-feedback"></span></label>
            </div></div>
            <div class="saas-form-section"><div class="saas-form-section-title"><span>03</span><div><strong>Primer usuario Director</strong><small>La contraseña debe cambiarse después del primer acceso</small></div></div><div class="form-grid form-grid-3">
                <label class="form-field"><span>Nombres *</span><input class="form-control" name="admin_nombres" maxlength="100" required><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Apellido paterno *</span><input class="form-control" name="admin_apellido_paterno" maxlength="80" required><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Apellido materno</span><input class="form-control" name="admin_apellido_materno" maxlength="80"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>DNI *</span><input class="form-control" name="admin_dni" maxlength="8" inputmode="numeric" required><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Email de acceso *</span><input class="form-control" type="email" name="admin_email" required><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Teléfono</span><input class="form-control" name="admin_telefono" maxlength="20"><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Contraseña inicial *</span><input class="form-control" type="password" name="admin_password" minlength="12" autocomplete="new-password" required><span class="invalid-feedback"></span></label>
                <label class="form-field"><span>Confirmar contraseña *</span><input class="form-control" type="password" name="admin_password_confirmation" minlength="12" autocomplete="new-password" required><span class="invalid-feedback"></span></label>
            </div></div>
        </div><div class="modal-footer record-modal-footer"><span class="modal-footnote"><i class="fa-solid fa-lock"></i> Los datos y roles se crean en una única transacción.</span><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary app-primary-button" type="submit" data-onboard-submit><i class="fa-solid fa-building-circle-check me-2"></i>Crear institución</button></div></form>
    </div></div></div>

    <div class="modal fade" id="subscriptionModal" tabindex="-1" aria-labelledby="subscriptionTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content record-modal">
        <div class="modal-header record-modal-header"><div><span class="section-kicker">ADMINISTRAR CONTRATO</span><h2 class="modal-title" id="subscriptionTitle">Suscripción</h2><p class="mb-0" data-subscription-institution></p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <form data-subscription-form data-base="{{ $subscriptionBase }}"><div class="modal-body"><div class="form-grid form-grid-2">
            <label class="form-field"><span>Plan *</span><select class="form-select" name="plan_id" required>@foreach($plans as $plan)<option value="{{ $plan['id'] }}">{{ $plan['nombre'] }}</option>@endforeach</select></label>
            <label class="form-field"><span>Ciclo *</span><select class="form-select" name="ciclo"><option value="trial">Trial</option><option value="mensual">Mensual</option><option value="anual">Anual</option></select></label>
            <label class="form-field"><span>Estado *</span><select class="form-select" name="estado"><option value="trial">Trial</option><option value="activa">Activa</option><option value="por_vencer">Por vencer</option><option value="suspendida">Suspendida</option></select></label>
            <label class="form-field"><span>Fecha de inicio *</span><input class="form-control" type="date" name="fecha_inicio" required></label>
            <label class="form-field"><span>Fecha de vencimiento</span><input class="form-control" type="date" name="fecha_fin"></label>
            <label class="form-field form-field-wide"><span>Límites personalizados (JSON opcional)</span><textarea class="form-control" name="limites_override_json" rows="4" placeholder='{"max_sedes": 12, "max_estudiantes": 8000}'></textarea><small class="form-hint">Claves permitidas: max_sedes, max_estudiantes, max_almacenamiento_mb y modulos_habilitados.</small><span class="invalid-feedback"></span></label>
        </div></div><div class="modal-footer record-modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary app-primary-button" type="submit" data-subscription-submit><i class="fa-solid fa-floppy-disk me-2"></i>Guardar suscripción</button></div></form>
    </div></div></div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net/2.3.8/js/dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net-bs5/2.3.8/js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('js/saas/institutions.js') }}" defer></script>
@endpush
