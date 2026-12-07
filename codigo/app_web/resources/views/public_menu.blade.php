{{-- app_web/resources/views/public_menu.blade.php --}}
@extends('layouts.app')
@section('title', 'Carta Digital QR — ' . $business->name)

@section('content')
<main class="gh-container">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:0.8rem;">
        <div>
            <span class="badge badge-orange">Vista Principal 1 · Carta Digital QR (Solo lectura)</span>
            <h1 style="font-size:1.55rem;font-weight:900;margin-top:0.25rem;">{{ $business->name }}</h1>
            <p style="font-size:0.86rem;color:#5c6678;margin-top:0.15rem;">
                Consulta nuestra carta, valores nutricionales BEDCA y alérgenos. Pide a tu camarero en sala.
            </p>
        </div>
        <div style="display:flex;gap:0.5rem;align-items:center;">
            @if(!empty($user) && in_array($user['role'], ['customer', 'admin'], true))
                <a href="{{ route('customer.order') }}" class="btn btn-outline">Pedir a domicilio / recoger</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline">Pedir a domicilio / recoger</a>
            @endif
        </div>
    </div>

    {{-- Filtro rapido de los 14 alergenos (0 excluidos por defecto) --}}
    <section class="card" style="margin-bottom:1rem;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;">
            <strong>Pulsa un alérgeno para ocultar los platos que lo contienen:</strong>
            <span id="excluded-count" class="badge badge-blue">0 excluido(s)</span>
        </div>
        <div class="allergen-chips">
            @foreach($allergens as $alg)
                <button type="button" class="allergen-chip" data-code="{{ $alg->code }}">
                    {{ $alg->name }}
                </button>
            @endforeach
        </div>
    </section>

    {{-- Listado de categorias y platos (solo consulta, sin carrito ni botones de anadir) --}}
    @foreach($categories as $cat)
        <section class="card" style="margin-bottom:1rem;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;">
                <h2 style="font-size:1.15rem;font-weight:900;">{{ $cat->name }}</h2>
                <span class="badge badge-blue">{{ $cat->station->name }}</span>
            </div>

            <div class="dish-grid-public">
                @foreach($cat->products as $prod)
                    <article class="dish-card" data-allergens="{{ $prod->allergen_codes }}">
                        <div>
                            <div style="display:flex;justify-content:space-between;gap:0.5rem;align-items:center;">
                                <strong style="font-size:1rem;">{{ $prod->name }}</strong>
                                <strong style="font-size:1.1rem;color:#f05a1a;white-space:nowrap;">{{ number_format($prod->price, 2, ',', '.') }} €</strong>
                            </div>
                            <p style="font-size:0.84rem;color:#5c6678;margin:0.35rem 0 0.6rem;">{{ $prod->description }}</p>
                            <div style="display:flex;flex-wrap:wrap;gap:0.35rem;">
                                <span class="badge badge-green">{{ $prod->computed_kcal }} kcal</span>
                                @forelse($prod->computed_allergens as $a)
                                    <span class="badge badge-amber">{{ $a->name }}</span>
                                @empty
                                    <span class="badge badge-blue">Sin alérgenos</span>
                                @endforelse
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach
</main>
@endsection
