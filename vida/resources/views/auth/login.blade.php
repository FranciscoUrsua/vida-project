@extends('layouts.public', ['title' => 'Acceso — VIDA 360'])

{{--
    Portada (docs/instrucciones-cli/2026-12-portada.md, P1–P11): cabecera, presentación con la
    tarjeta de acceso, banda con software libre, documentación y demo, y pie. El formulario de
    acceso no cambia (P4). Enlaces del repositorio y de la documentación en config/vida.php.
--}}
@php
    $repositorio = config('vida.portada.repositorio_url');
    $documentacion = config('vida.portada.documentacion', []);
    $hayDocumentacion = collect($documentacion)->contains(fn (array $entrada) => filled($entrada['url'] ?? null));
@endphp

@section('content')
<div class="d-flex flex-column min-vh-100">
    <header class="bg-white border-bottom">
        <div class="container-xl d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
            <a href="{{ route('login') }}" class="d-inline-flex align-items-center gap-2 text-body text-decoration-none lh-lg">
                <img src="{{ asset('images/vida360-mark.svg') }}" alt="" width="32" height="32">
                <span class="fs-5"><span class="fw-bold">VIDA</span> 360</span>
            </a>
            <nav aria-label="Principal">
                <ul class="nav">
                    <li class="nav-item">
                        <a href="#documentacion" class="nav-link d-inline-flex align-items-center gap-2 lh-lg">
                            Documentación
                            @unless ($hayDocumentacion)
                                <span class="badge bg-accent-subtle text-accent-emphasis fw-semibold">Pronto</span>
                            @endunless
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ $repositorio }}" class="nav-link d-inline-flex align-items-center gap-2 lh-lg" rel="noopener">
                            <x-heroicon-o-code-bracket class="icon-20" aria-hidden="true"/>
                            GitHub
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="bg-body flex-grow-1">
        <div class="container-xl py-4 py-lg-5">
            <div class="row g-4 g-lg-5 align-items-center">
                {{-- En el DOM, la tarjeta primero: en móvil va arriba y el foco pasa de la cabecera al formulario (P9) --}}
                <div class="col-12 col-lg-5 order-lg-last">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4 p-md-5">
                            <div class="d-flex justify-content-end mb-4">
                                <span class="badge bg-secondary-subtle text-secondary-emphasis text-uppercase">{{ config('app.env_label') }}</span>
                            </div>

                        <header class="mb-4">
                            <h2 class="h4 fw-bold mb-1">{{ saludo() }}</h2>
                            <p class="text-body-secondary mb-0">Introduce tus credenciales para acceder</p>
                        </header>

                        @if (session('status'))
                            <div class="alert alert-success small py-2" role="status">{{ session('status') }}</div>
                        @endif
                        @if ($errors->any())
                            <div class="alert alert-danger small py-2" role="alert">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.post') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">Correo electrónico</label>
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    class="form-control @error('email') is-invalid @enderror"
                                    value="{{ old('email') }}"
                                    autocomplete="email"
                                    required
                                    autofocus
                                    @if ($errors->has('email')) aria-describedby="email-error" @endif
                                >
                                @error('email')
                                    <div id="email-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label small fw-semibold">Contraseña</label>
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    class="form-control @error('password') is-invalid @enderror"
                                    autocomplete="current-password"
                                    required
                                    @if ($errors->has('password')) aria-describedby="password-error" @endif
                                >
                                @error('password')
                                    <div id="password-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary fw-semibold">Entrar</button>
                            </div>
                        </form>

                        <hr>

                        <div class="text-center small text-body-secondary">
                            <a href="{{ route('contrasena.olvidada') }}" class="text-decoration-none">¿Olvidaste tu contraseña?</a>
                        </div>

                        <div class="text-center small text-body-secondary mt-3">
                            ¿Necesitas ayuda? <a href="mailto:soporte@vida360.es" class="text-decoration-none">Contacta con soporte</a>
                        </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-7 order-lg-first">
                    <p class="small fw-semibold text-uppercase text-accent-emphasis mb-2">Plataforma de servicios sociales · Software libre</p>
                    <h1 class="display-5 fw-bold mb-3">Una visión integral de cada persona, compartida por quienes la atienden</h1>
                    <p class="lead text-body-secondary mb-4">VIDA 360 reúne en un mismo lugar la Historia Social única, los planes de intervención, las prestaciones, la agenda y los centros, para que cada profesional tenga lo que necesita cuando lo necesita.</p>
                    <img src="{{ asset('images/portada/barrio.svg') }}" alt="" class="img-fluid d-none d-md-block">
                </div>
            </div>
        </div>
    </main>

    <section class="bg-body-tertiary" aria-label="Sobre VIDA 360">
        <div class="container-xl py-5">
            @if (config('app.demo'))
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            @else
                <div class="row row-cols-1 row-cols-md-2 g-4">
            @endif
                <div class="col">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <x-heroicon-o-code-bracket class="icon-20 text-primary mb-2" aria-hidden="true"/>
                            <h2 class="h5 fw-bold">Software libre</h2>
                            <p class="text-body-secondary">VIDA 360 se publica con licencia Apache 2.0. Cualquier administración puede usarlo, adaptarlo y mejorarlo. Si trabajas en servicios sociales o desarrollas software público, tu contribución cuenta.</p>
                            <a href="{{ $repositorio }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-2 lh-lg" rel="noopener">
                                <x-heroicon-o-code-bracket class="icon-20" aria-hidden="true"/>
                                Contribuir en GitHub
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card h-100 border-0 shadow-sm" id="documentacion">
                        <div class="card-body p-4">
                            <x-heroicon-o-book-open class="icon-20 text-primary mb-2" aria-hidden="true"/>
                            <h2 class="h5 fw-bold d-flex flex-wrap align-items-center gap-2">
                                Documentación técnica
                                @unless ($hayDocumentacion)
                                    <span class="badge bg-accent-subtle text-accent-emphasis fw-semibold fs-6">Próximamente</span>
                                @endunless
                            </h2>
                            <ul class="list-unstyled mb-0">
                                @foreach ($documentacion as $entrada)
                                    <li class="py-1">
                                        @if (filled($entrada['url'] ?? null))
                                            <a href="{{ $entrada['url'] }}" class="d-inline-block lh-lg">{{ $entrada['titulo'] }}</a>
                                        @else
                                            <span class="text-body-secondary">{{ $entrada['titulo'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>

                @if (config('app.demo'))
                    <div class="col">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body p-4">
                                <x-heroicon-o-information-circle class="icon-20 text-primary mb-2" aria-hidden="true"/>
                                <h2 class="h5 fw-bold">Sobre esta demo</h2>
                                <p class="text-body-secondary mb-0">Todas las personas, centros e historias sociales que verás son ficticios. Puedes recorrer todos los módulos sin miedo a modificar información real.</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <footer class="bg-white border-top">
        <div class="container-xl py-3 small text-body-secondary">
            VIDA 360 · Visión Integral de la Persona en Atención Social — Licencia Apache 2.0
        </div>
    </footer>
</div>
@endsection
