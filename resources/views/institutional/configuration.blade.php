@extends('layouts.app')

@section('title', 'Configuración institucional')

@section('content')
    @php($configuracion = $institucion->configuracion_json ?? [])

    <div class="institutional-page-header">
        <div>
            <div class="eyebrow"><span class="eyebrow-line"></span> INSTITUCIONAL <span class="eyebrow-dot">·</span> PERFIL DEL COLEGIO</div>
            <h1>Configuración institucional</h1>
            <p class="heading-subtitle">Mantén actualizados los datos oficiales y las preferencias de operación.</p>
        </div>
        <span class="context-chip"><i class="fa-solid fa-building-columns"></i>{{ $institucion->nombre_comercial ?: $institucion->razon_social }}</span>
    </div>

    <form class="institution-config-form" data-institution-config-form data-endpoint="{{ route('institutional.configuration.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        <section class="institutional-card config-section-card">
            <div class="institutional-card-heading">
                <span class="institutional-card-icon"><i class="fa-solid fa-landmark"></i></span>
                <div><h2>Identidad legal</h2><p>Información usada en documentos y comunicaciones oficiales.</p></div>
            </div>
            <div class="row g-3">
                <div class="col-12 col-lg-7">
                    <label class="form-label" for="razon_social">Razón social <span class="required-mark">*</span></label>
                    <input class="form-control" id="razon_social" name="razon_social" value="{{ $institucion->razon_social }}" maxlength="180" required data-error-for="razon_social">
                    <div class="invalid-feedback"></div>
                </div>
                <div class="col-12 col-lg-5">
                    <label class="form-label" for="nombre_comercial">Nombre comercial</label>
                    <input class="form-control" id="nombre_comercial" name="nombre_comercial" value="{{ $institucion->nombre_comercial }}" maxlength="150" data-error-for="nombre_comercial">
                    <div class="invalid-feedback"></div>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="codigo_modular_general">Código modular general</label>
                    <input class="form-control" id="codigo_modular_general" name="codigo_modular_general" value="{{ $institucion->codigo_modular_general }}" maxlength="15" inputmode="numeric" placeholder="Ej. 1501234" data-error-for="codigo_modular_general">
                    <div class="form-text">Código Minedu; se conservan los ceros iniciales.</div><div class="invalid-feedback"></div>
                </div>
                <div class="col-12 col-md-8">
                    <label class="form-label" for="direccion_fiscal">Dirección fiscal</label>
                    <input class="form-control" id="direccion_fiscal" name="direccion_fiscal" value="{{ $institucion->direccion_fiscal }}" maxlength="255" data-error-for="direccion_fiscal">
                    <div class="invalid-feedback"></div>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="telefono">Teléfono de contacto</label>
                    <input class="form-control" id="telefono" name="telefono" value="{{ $institucion->telefono }}" maxlength="30" data-error-for="telefono">
                    <div class="invalid-feedback"></div>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="email_contacto">Correo de contacto</label>
                    <input class="form-control" id="email_contacto" name="email_contacto" type="email" value="{{ $institucion->email_contacto }}" maxlength="150" data-error-for="email_contacto">
                    <div class="invalid-feedback"></div>
                </div>
            </div>
        </section>

        <section class="institutional-card config-section-card">
            <div class="institutional-card-heading">
                <span class="institutional-card-icon"><i class="fa-solid fa-sliders"></i></span>
                <div><h2>Preferencias de operación</h2><p>Ajustes base para la gestión diaria del colegio.</p></div>
            </div>
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="moneda">Moneda</label>
                    <select class="form-select" id="moneda" name="configuracion[moneda]" data-error-for="configuracion.moneda">
                        <option value="PEN" @selected(($configuracion['moneda'] ?? 'PEN') === 'PEN')>Sol peruano (PEN)</option>
                        <option value="USD" @selected(($configuracion['moneda'] ?? 'PEN') === 'USD')>Dólar estadounidense (USD)</option>
                    </select>
                    <div class="invalid-feedback"></div>
                </div>
                <div class="col-12 col-md-5">
                    <label class="form-label" for="zona_horaria">Zona horaria</label>
                    <select class="form-select" id="zona_horaria" name="configuracion[zona_horaria]" data-error-for="configuracion.zona_horaria">
                        <option value="America/Lima" @selected(($configuracion['zona_horaria'] ?? 'America/Lima') === 'America/Lima')>Lima · UTC−05:00</option>
                        <option value="America/Bogota" @selected(($configuracion['zona_horaria'] ?? '') === 'America/Bogota')>Bogotá · UTC−05:00</option>
                        <option value="America/Santiago" @selected(($configuracion['zona_horaria'] ?? '') === 'America/Santiago')>Santiago · hora local</option>
                    </select>
                    <div class="invalid-feedback"></div>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="redondeo">Decimales de redondeo</label>
                    <select class="form-select" id="redondeo" name="configuracion[redondeo]" data-error-for="configuracion.redondeo">
                        @for($precision = 0; $precision <= 4; $precision++)
                            <option value="{{ $precision }}" @selected((int) ($configuracion['redondeo'] ?? 2) === $precision)>{{ $precision }} {{ $precision === 1 ? 'decimal' : 'decimales' }}</option>
                        @endfor
                    </select>
                    <div class="invalid-feedback"></div>
                </div>
            </div>
        </section>

        <section class="institutional-card config-section-card logo-section-card">
            <div class="institutional-card-heading">
                <span class="institutional-card-icon"><i class="fa-regular fa-image"></i></span>
                <div><h2>Logotipo y marca</h2><p>El logotipo aparece en las comunicaciones institucionales.</p></div>
                @unless($marcaBlanca)<span class="plan-pill logo-plan-pill">PRO</span>@endunless
            </div>

            @if($marcaBlanca)
                <div class="logo-upload-layout">
                    <div class="logo-preview" data-logo-preview>
                        @if($institucion->logo_path)
                            <img src="{{ asset('storage/'.$institucion->logo_path) }}" alt="Logotipo institucional actual">
                        @else
                            <i class="fa-regular fa-image"></i><span>Sin logotipo</span>
                        @endif
                    </div>
                    <div class="logo-upload-copy">
                        <label class="form-label" for="logo">Subir o reemplazar logotipo</label>
                        <input class="form-control" id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" data-error-for="logo">
                        <div class="form-text">PNG, JPG o WebP. Tamaño máximo: 2 MB.</div><div class="invalid-feedback"></div>
                    </div>
                </div>
            @else
                <div class="feature-lock-card">
                    <span class="feature-lock-icon"><i class="fa-solid fa-lock"></i></span>
                    <div class="feature-lock-copy"><strong>Personalización avanzada</strong><p>La carga de logotipo y la marca blanca están disponibles desde el plan Pro.</p><label class="visually-hidden" for="logo_locked">Logotipo institucional</label><input class="form-control" id="logo_locked" type="file" disabled aria-describedby="logo-locked-note"><small id="logo-locked-note">Función bloqueada por el plan actual.</small></div>
                    <span class="badge text-bg-primary-subtle">PRO</span>
                </div>
            @endif
        </section>

        <div class="institution-config-actions">
            <span><i class="fa-solid fa-shield-halved"></i> Los cambios se guardan para la institución activa.</span>
            <button class="btn btn-primary institutional-save-button" type="submit" data-submit-label="Guardar configuración">
                <i class="fa-solid fa-check"></i><span>Guardar configuración</span>
            </button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/institutional/configuration.js') }}" defer></script>
@endpush
