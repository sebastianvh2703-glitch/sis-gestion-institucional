@extends('layouts.app')

@section('title', 'Catálogo de planes SaaS')

@section('content')
    <x-ui.page-header title="Planes SaaS" description="Precios, cuotas y módulos disponibles para las instituciones." eyebrow="AulaCore · Catálogo comercial">
        <x-slot:actions><a href="{{ route('saas.institutions.index') }}" class="btn btn-outline-primary"><i class="fa-solid fa-arrow-left me-2"></i>Volver a instituciones</a></x-slot:actions>
    </x-ui.page-header>

    @if(count($plans) === 0)
        <x-ui.empty-state title="No hay planes disponibles" description="Agrega o sincroniza los planes comerciales antes de administrar sus límites." icon="fa-solid fa-layer-group" />
    @else
    <div class="saas-plan-grid ui3-plan-grid">
        @foreach($plans as $plan)
            <article class="saas-plan-card {{ $plan['slug'] === 'enterprise' ? 'is-featured' : '' }}">
                <header class="saas-plan-card-heading"><div><span class="section-kicker">{{ strtoupper($plan['slug']) }}</span><h2>{{ $plan['nombre'] }}</h2></div><x-ui.badge :variant="$plan['activo'] ? 'success' : 'neutral'">{{ $plan['activo'] ? 'Activo' : 'Inactivo' }}</x-ui.badge></header>
                <div class="saas-plan-usage"><span>{{ $plan['suscripciones_count'] ?? '' }}</span><small>instituciones con suscripción</small></div>
                <form data-plan-form data-endpoint="{{ $updateBase }}/{{ $plan['id'] }}">
                    <input type="hidden" name="nombre" value="{{ $plan['nombre'] }}">
                    <div class="form-grid form-grid-2">
                        <label class="form-field"><span>Precio mensual (S/) *</span><input class="form-control tabular-nums" type="number" min="0" step="0.01" name="precio_mensual" value="{{ $plan['precio_mensual'] }}" required></label>
                        <label class="form-field"><span>Precio anual (S/) *</span><input class="form-control tabular-nums" type="number" min="0" step="0.01" name="precio_anual" value="{{ $plan['precio_anual'] }}" required></label>
                        <label class="form-field"><span>Máximo de sedes *</span><input class="form-control tabular-nums" type="number" min="1" name="max_sedes" value="{{ $plan['max_sedes'] }}" required></label>
                        <label class="form-field"><span>Máximo de estudiantes *</span><input class="form-control tabular-nums" type="number" min="1" name="max_estudiantes" value="{{ $plan['max_estudiantes'] }}" required></label>
                        <label class="form-field"><span>Almacenamiento (MB) *</span><input class="form-control tabular-nums" type="number" min="1" name="max_almacenamiento_mb" value="{{ $plan['max_almacenamiento_mb'] }}" required></label>
                        <label class="form-field"><span>Marca blanca</span><select class="form-select" name="marca_blanca"><option value="0" @selected(!$plan['marca_blanca'])>No</option><option value="1" @selected($plan['marca_blanca'])>Sí</option></select></label>
                    </div>
                    <div class="saas-module-picker"><div class="saas-module-picker-heading"><span class="section-kicker">MÓDULOS HABILITADOS</span><small>Los checks definen el feature gating comercial.</small></div><div class="saas-module-grid">
                        @foreach($modules as $key => $label)
                            <label class="saas-module-option"><input class="form-check-input" type="checkbox" name="modulos_habilitados[]" value="{{ $key }}" @checked(in_array($key, $plan['modulos_habilitados_json'], true))><span>{{ $label }}</span></label>
                        @endforeach
                    </div></div>
                    <div class="saas-plan-footer"><label class="form-check"><input class="form-check-input" type="checkbox" name="activo" value="1" @checked($plan['activo'])><span class="form-check-label">Plan disponible para nuevas suscripciones</span></label><button class="btn btn-primary app-primary-button" type="submit" data-plan-submit><i class="fa-solid fa-floppy-disk me-2"></i>Guardar plan</button></div>
                </form>
            </article>
        @endforeach
    </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/saas/plans.js') }}" defer></script>
@endpush
