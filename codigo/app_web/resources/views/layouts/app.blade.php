{{-- app_web/resources/views/layouts/app.blade.php --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'GastroHub')</title>
    <link rel="stylesheet" href="{{ asset('css/gastrohub.css') }}">
</head>
<body>
    @php $u = session('gh_user'); @endphp
    <header class="gh-topbar">
        <div class="gh-brand">
            <img src="{{ asset('img/logo-gastrohub.png') }}" alt="GastroHub">
            <span class="gh-brand-name">Gastro<span>Hub</span></span>
            @if($u)
                <span class="gh-tenant-pill">{{ $u['business_name'] }}</span>
            @elseif(isset($business))
                <span class="gh-tenant-pill">{{ $business->name }}</span>
            @endif
        </div>

        @if($u)
        <nav class="gh-nav">
            @if(in_array($u['role'], ['customer', 'admin']))
                <a href="{{ route('public.menu', ['slug' => $u['business_slug']]) }}" class="{{ request()->routeIs('public.menu') ? 'active' : '' }}">1. Carta QR</a>
                <a href="{{ route('customer.order') }}" class="{{ request()->routeIs('customer.order') ? 'active' : '' }}">1b. Pedir Online</a>
            @endif
            @if(in_array($u['role'], ['waiter', 'admin']))
                <a href="{{ route('waiter.pos') }}" class="{{ request()->routeIs('waiter.pos') ? 'active' : '' }}">2. Sala TPV</a>
            @endif
            @if(in_array($u['role'], ['cook', 'admin']))
                <a href="{{ route('kitchen.kds') }}" class="{{ request()->routeIs('kitchen.kds') ? 'active' : '' }}">3. Cocina KDS</a>
            @endif
            @if(in_array($u['role'], ['driver', 'admin']))
                <a href="{{ route('driver.route') }}" class="{{ request()->routeIs('driver.route') ? 'active' : '' }}">4. Reparto</a>
            @endif
            @if($u['role'] === 'admin')
                <a href="{{ route('admin.panel') }}" class="{{ request()->routeIs('admin.panel') ? 'active' : '' }}">Admin</a>
            @endif
        </nav>

        <div class="gh-user-area">
            <span class="gh-live-dot">● En vivo</span>
            <span><strong>{{ $u['full_name'] }}</strong></span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost">Salir</button>
            </form>
        </div>
        @else
        <div class="gh-user-area">
            <a href="{{ route('login') }}" class="btn btn-ghost">Iniciar sesión</a>
        </div>
        @endif
    </header>

    @yield('content')

    <div id="gh-toast" class="gh-toast" role="status" aria-live="polite"></div>

    <script src="{{ asset('js/gastrohub.js') }}"></script>
</body>
</html>
