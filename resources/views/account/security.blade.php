@extends('layouts.app')

@section('title', 'Seguridad de la cuenta')

@section('content')
    <div class="module-heading">
        <div><div class="eyebrow"><span class="eyebrow-line"></span> CUENTA</div><h1>Seguridad de acceso</h1><p>Actualiza tu contraseña para proteger la información institucional.</p></div>
    </div>
    <section class="card border-0 shadow-sm" style="max-width: 42rem">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('account.security.password.update') }}" class="vstack gap-3">
                @csrf @method('PUT')
                <div><label class="form-label" for="current_password">Contraseña actual</label><input class="form-control @error('current_password') is-invalid @enderror" type="password" id="current_password" name="current_password" autocomplete="current-password" required><div class="invalid-feedback">{{ $errors->first('current_password') }}</div></div>
                <div><label class="form-label" for="password">Nueva contraseña</label><input class="form-control @error('password') is-invalid @enderror" type="password" id="password" name="password" autocomplete="new-password" minlength="8" required><div class="form-text">Usa 8 caracteres como mínimo, con mayúscula, minúscula y número.</div><div class="invalid-feedback">{{ $errors->first('password') }}</div></div>
                <div><label class="form-label" for="password_confirmation">Confirma la nueva contraseña</label><input class="form-control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="8" required></div>
                <div><button class="btn btn-primary" type="submit"><i class="fa-solid fa-key me-1"></i>Actualizar contraseña</button></div>
            </form>
        </div>
    </section>
@endsection
