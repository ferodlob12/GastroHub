{{-- app_web/resources/views/login.blade.php --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión — GastroHub</title>
    <link rel="stylesheet" href="{{ asset('css/gastrohub.css') }}">
</head>
<body>
<div class="login-wrap">
    <section class="login-left">
        <div style="display:flex;align-items:center;gap:1rem;">
            <img src="{{ asset('img/logo-gastrohub.png') }}" alt="Logo GastroHub" style="width:62px;height:62px;background:#fff;border-radius:14px;padding:5px;">
            <div>
                <h2 style="font-size:1.55rem;font-weight:900;">Gastro<span style="color:#f05a1a;">Hub</span></h2>
                <p style="color:#cbd5e1;font-size:0.88rem;">Gestión de restaurante en tiempo real</p>
            </div>
        </div>

        <div>
            <h1 style="font-size:2.2rem;font-weight:900;line-height:1.18;margin-bottom:1rem;">
                La operación de tu restaurante, <span style="color:#f05a1a;">conectada en tiempo real</span>.
            </h1>
            <p style="color:#cbd5e1;font-size:1rem;max-width:480px;">
                Sala, cocina KDS, reparto propio y carta QR con alérgenos y calorías en una sola aplicación web rápida y táctil.
            </p>
        </div>

        <p style="font-size:0.82rem;color:#94a3b8;">
            Grupo 01 · 2.º DAW · Darío García Gallego y Fernando Rodríguez Lobato · Curso 2026/2027
        </p>
    </section>

    <section class="login-right">
        <div class="login-box">
            <h2 style="font-size:1.45rem;font-weight:900;">Acceso a GastroHub</h2>
            <p style="font-size:0.88rem;color:#5c6678;margin-top:0.2rem;">Elige tu local y entra con tu cuenta.</p>

            @if($errors->any())
                <div class="alert-error" role="alert" data-testid="login-error">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}">
                @csrf

                <div class="role-switch">
                    <label class="{{ old('account_type', 'employee') === 'employee' ? 'selected' : '' }}">
                        <input type="radio" name="account_type" value="employee" {{ old('account_type', 'employee') === 'employee' ? 'checked' : '' }}>
                        Personal del local
                    </label>
                    <label class="{{ old('account_type') === 'customer' ? 'selected' : '' }}">
                        <input type="radio" name="account_type" value="customer" {{ old('account_type') === 'customer' ? 'checked' : '' }}>
                        Cliente
                    </label>
                </div>

                <div class="field">
                    <label for="business_slug">Establecimiento</label>
                    <select id="business_slug" name="business_slug" required>
                        @foreach($businesses as $biz)
                            <option value="{{ $biz->slug }}" {{ old('business_slug', 'la-plaza') === $biz->slug ? 'selected' : '' }}>
                                {{ $biz->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="email">Correo electrónico</label>
                    <input id="email" type="email" name="email" value="{{ old('email', 'camarero@laplaza.gastrohub.test') }}" required>
                </div>

                <div class="field">
                    <label for="password">Contraseña</label>
                    <input id="password" type="password" name="password" value="Camarero2627!" required>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;" data-testid="login-submit">
                    Entrar
                </button>
            </form>

            <div class="demo-bar">
                <strong style="font-size:0.78rem;color:#5c6678;text-transform:uppercase;">Accesos rápidos de prueba</strong>
                <div class="demo-btns">
                    <button type="button" class="demo-btn" data-type="employee" data-email="camarero@laplaza.gastrohub.test" data-pass="Camarero2627!">Camarero</button>
                    <button type="button" class="demo-btn" data-type="employee" data-email="cocinero@laplaza.gastrohub.test" data-pass="Cocinero2627!">Cocinero KDS</button>
                    <button type="button" class="demo-btn" data-type="employee" data-email="repartidor@laplaza.gastrohub.test" data-pass="Repartidor2627!">Repartidor</button>
                    <button type="button" class="demo-btn" data-type="customer" data-email="cliente@laplaza.gastrohub.test" data-pass="Cliente2627!">Cliente</button>
                    <button type="button" class="demo-btn" data-type="employee" data-email="admin@laplaza.gastrohub.test" data-pass="Admin2627!">Admin</button>
                </div>
                <div style="margin-top:0.85rem;text-align:center;">
                    <a href="{{ route('public.menu') }}" style="font-size:0.84rem;font-weight:700;color:#f05a1a;text-decoration:none;">
                        Ver Carta Digital QR pública (sin iniciar sesión) →
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
<script src="{{ asset('js/gastrohub.js') }}"></script>
</body>
</html>
