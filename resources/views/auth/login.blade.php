@php
    use App\Support\Icons;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $settings['business_name'] ?? 'Todo Fiestas Mariangel' }} — Inicia sesión</title>
    <link rel="stylesheet" href="{{ asset('estilos.css') }}">
</head>
<body>
<main class="login-page">
    <div class="login-decoration d1"></div>
    <div class="login-decoration d2"></div>

    <section class="login-card">
        <div class="login-brand">
            <div class="logo-wrap">
                <img src="{{ asset('Logo festivo Mariangel Todo Fiestas.png') }}" alt="Todo Fiestas Mariangel">
            </div>
            <p>Tu negocio, organizado y listo para celebrar.</p>
        </div>

        <form method="POST" action="{{ route('auth.login') }}" class="login-form" autocomplete="off">
            @csrf
            <button type="submit" aria-hidden="true" tabindex="-1" style="position:absolute;width:0;height:0;padding:0;border:0;overflow:hidden"></button>
            <div>
                <span class="eyebrow">BIENVENIDO</span>
                <h1>Inicia sesión</h1>
                <p>Ingresa tus datos para continuar</p>
            </div>

            @if (session('login_error'))
                <div class="login-error">{{ session('login_error') }}</div>
            @endif

            <label>Correo electrónico
                <input name="email" value="{{ $typedEmail ?? '' }}" placeholder="Escribe tu correo" autocomplete="off" required autofocus>
            </label>

            <label>Contraseña
                <div class="password-field">
                    <input name="password" type="{{ $showPassword ? 'text' : 'password' }}" value="{{ $typedPass ?? '' }}" placeholder="Escribe tu contraseña" autocomplete="new-password" required>
                    <button type="submit" name="toggle_password" value="{{ $showPassword ? '0' : '1' }}" formnovalidate>
                        {{ $showPassword ? 'Ocultar' : 'Ver' }}
                    </button>
                </div>
            </label>

            <button class="btn primary login-btn" type="submit">
                Ingresar {!! Icons::svg('arrow') !!}
            </button>

            <p class="login-help">¿Necesitas ayuda? Comunícate con el administrador.</p>
        </form>
    </section>

    <p class="location">{{ $settings['location'] ?? 'Salazar, Norte de Santander' }}</p>
</main>

@if (session('notice'))
    <div class="action-toast">
        <span>{!! Icons::svg('check', 17) !!}</span>
        {{ session('notice') }}
    </div>
@endif
</body>
</html>
