@extends('layouts.app')

@section('title', 'Roles y permisos')

@section('content')
    <div class="institutional-module" data-roles-module data-resource-base="{{ $resourceBase }}" data-initial-role="{{ $roles->first()?->id }}">
        <x-ui.page-header title="Roles y permisos" description="Define qué módulos puede consultar y operar cada perfil de {{ $institucion?->nombre_comercial ?? 'la institución' }}." eyebrow="Institucional · Control de acceso">
            <x-slot:actions><div class="role-security-note"><i class="fa-solid fa-shield-halved"></i><span>Los cambios afectan solo a esta institución.</span></div></x-slot:actions>
        </x-ui.page-header>

        <section class="role-workspace">
            <aside class="institutional-card role-list-card">
                <div class="institutional-card-heading"><span class="institutional-card-icon"><i class="fa-solid fa-users-gear"></i></span><div><h2>Perfiles base</h2><p>{{ $roles->count() }} roles institucionales</p></div></div>
                <div class="role-list" role="listbox" aria-label="Selecciona un rol">
                    @foreach($roles as $role)
                        <button type="button" class="role-list-item {{ $loop->first ? 'is-selected' : '' }}" data-role-choice="{{ $role->id }}" role="option" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                            <span class="role-list-icon"><i class="fa-solid {{ $role->name === 'promotor_director' ? 'fa-user-tie' : ($role->name === 'docente' ? 'fa-chalkboard-user' : 'fa-user-gear') }}"></i></span>
                            <span class="role-list-copy"><strong>{{ str($role->name)->replace('_', ' ')->title() }}</strong><small>{{ $role->permissions->count() }} permisos asignados</small></span>
                            <i class="fa-solid fa-chevron-right role-list-chevron"></i>
                        </button>
                    @endforeach
                </div>
                <div class="role-base-footnote"><i class="fa-solid fa-lock"></i> Los roles base no se pueden eliminar.</div>
            </aside>

            <section class="institutional-card role-permission-card" aria-live="polite">
                <div class="role-editor-heading"><div><span class="section-kicker">MATRIZ DE ACCESO</span><h2 data-role-title>Selecciona un rol</h2><p data-role-description>Los permisos se agrupan por módulos.</p></div><x-ui.badge variant="info" data-role-badge>Base institucional</x-ui.badge></div>
                <div class="role-permission-groups" data-permission-groups><x-ui.empty-state class="role-empty-state" title="Selecciona un perfil" description="Elige un rol para cargar y administrar su matriz de permisos." icon="fa-solid fa-shield-halved" /></div>
                <div class="role-editor-footer"><span class="role-change-note"><i class="fa-regular fa-circle-info"></i> Cada módulo separa lectura de acciones de gestión.</span><span class="role-save-status" data-role-save-status aria-live="polite">Sin cambios pendientes</span><button class="btn btn-primary institutional-save-button" type="button" data-role-save disabled><i class="fa-solid fa-check"></i><span>Guardar permisos</span></button></div>
            </section>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/institutional/roles.js') }}" defer></script>
@endpush
