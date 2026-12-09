@extends('layouts.public', ['title' => 'Restablecer la contraseña — VIDA 360'])

{{-- Enlace de recuperación de contraseña (RestablecerContrasenaController) --}}
@section('content')
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-7 col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h4 fw-bold mb-2">Restablecer la contraseña</h1>
                    <p class="small text-body-secondary mb-4">
                        Al menos 12 caracteres, con letras y números.
                    </p>

                    <form method="POST" action="{{ route('password.update') }}">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Correo electrónico</label>
                            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required
                                   class="form-control @error('email') is-invalid @enderror"
                                   @if ($errors->has('email')) aria-describedby="email-error" @endif>
                            @error('email')
                                <div id="email-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label small fw-semibold">Contraseña nueva</label>
                            <input id="password" type="password" name="password" autocomplete="new-password" required autofocus
                                   class="form-control @error('password') is-invalid @enderror"
                                   @if ($errors->has('password')) aria-describedby="password-error" @endif>
                            @error('password')
                                <div id="password-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label small fw-semibold">Repite la contraseña nueva</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required class="form-control">
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary fw-semibold">Guardar la contraseña</button>
                        </div>
                    </form>

                    <hr>
                    <div class="text-center small">
                        <a href="{{ route('login') }}" class="text-decoration-none">Volver al acceso</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection
