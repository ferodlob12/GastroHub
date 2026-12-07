{{-- app_web/resources/views/customer_menu.blade.php --}}
@extends('layouts.app')
@section('title', 'Carta Digital — GastroHub')

@section('content')
<main class="gh-container">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:0.8rem;">
        <div>
            <span class="badge badge-orange">Vista Principal 1 · Carta Digital (Web y QR de Mesa)</span>
            <h1 style="font-size:1.55rem;font-weight:900;margin-top:0.25rem;">{{ $business->name }}</h1>
        </div>
        <div style="display:flex;gap:0.45rem;" data-mode-group>
            <button type="button" class="btn btn-primary" data-mode-btn>A domicilio</button>
            <button type="button" class="btn btn-outline" data-mode-btn>Para recoger</button>
            <button type="button" class="btn btn-outline" data-mode-btn>Mesa 03 (QR)</button>
        </div>
    </div>

    {{-- Estado del pedido en vivo --}}
    <section class="card" style="margin-bottom:1rem;border-left:5px solid #f05a1a;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;">
            <strong>Tu pedido #1041 · En seguimiento</strong>
            <div style="display:flex;gap:0.5rem;align-items:center;">
                <span class="badge badge-green">Estado actual: Listo</span>
                <button type="button" class="btn btn-outline" style="padding:0.35rem 0.7rem;font-size:0.8rem;" data-open-modal="modal-review">★ Valorar pedido</button>
            </div>
        </div>
        <div class="stepper">
            <div class="step-box step-done">1. Pendiente</div>
            <div class="step-box step-done">2. Aceptado</div>
            <div class="step-box step-done">3. En cocina</div>
            <div class="step-box step-now">4. Listo</div>
            <div class="step-box">5. En reparto</div>
            <div class="step-box">6. Entregado</div>
        </div>
    </section>

    {{-- Filtro rapido de los 14 alergenos --}}
    <section class="card" style="margin-bottom:1rem;">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <strong>Pulsa un alérgeno para ocultar los platos que lo contienen:</strong>
            <span id="excluded-count" class="badge badge-red">1 excluido(s)</span>
        </div>
        <div class="allergen-chips">
            @foreach($allergens as $alg)
                <button type="button" class="allergen-chip {{ $alg->code === 'mustard' ? 'excluded' : '' }}" data-code="{{ $alg->code }}">
                    {{ $alg->name }}
                </button>
            @endforeach
        </div>
    </section>

    <div class="menu-layout">
        <div>
            @foreach($categories as $cat)
                <section class="card" style="margin-bottom:1rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <h2 style="font-size:1.15rem;font-weight:900;">{{ $cat->name }}</h2>
                        <span class="badge badge-blue">{{ $cat->station->name }}</span>
                    </div>

                    <div class="dish-grid">
                        @foreach($cat->products as $prod)
                            <article class="dish-card" data-allergens="{{ $prod->allergen_codes }}">
                                <div>
                                    <div style="display:flex;justify-content:space-between;gap:0.5rem;align-items:center;">
                                        <strong style="font-size:1rem;">{{ $prod->name }}</strong>
                                        <strong style="font-size:1.1rem;color:#f05a1a;">{{ number_format($prod->price, 2, ',', '.') }} €</strong>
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
                                <button type="button" class="btn btn-primary" style="width:100%;"
                                        data-cart-add-name="{{ $prod->name }}"
                                        data-cart-add-price="{{ $prod->price }}">
                                    + Añadir
                                </button>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <aside class="card">
            <h3 style="font-size:1.15rem;font-weight:900;margin-bottom:0.8rem;">Tu Pedido</h3>
            <div id="client-cart-items">
                <div class="ticket-row">
                    <span><strong>1x</strong> Pizza Iberica de Bellota</span>
                    <strong>13,50 €</strong>
                </div>
                <div class="ticket-row">
                    <span><strong>1x</strong> Ensalada Mediterranea de Pollo</span>
                    <strong>9,80 €</strong>
                </div>
            </div>

            <div class="field" style="margin-top:0.9rem;">
                <label>Cupón de descuento</label>
                <div style="display:flex;gap:0.45rem;">
                    <input id="client-coupon" type="text" value="BIENVENIDA10">
                    <button type="button" id="client-apply-coupon" class="btn btn-outline">Aplicar</button>
                </div>
            </div>

            <div style="display:flex;justify-content:space-between;color:#128a52;font-weight:800;margin-bottom:0.4rem;">
                <span>Descuento 10 %</span><span id="client-cart-discount">-2,33 €</span>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:1.2rem;font-weight:900;margin-bottom:1rem;">
                <span>Total</span><span id="client-cart-total" style="color:#f05a1a;">20,97 €</span>
            </div>

            <button type="button" class="btn btn-primary btn-lg" style="width:100%;margin-bottom:0.55rem;" data-open-modal="modal-stripe">Pagar online (Stripe)</button>
            <button type="button" class="btn btn-outline" style="width:100%;" data-open-modal="modal-giftcard">Usar Tarjeta Regalo</button>
        </aside>
    </div>
</main>

{{-- MODAL: PAGO STRIPE (MODO TEST) --}}
<div id="modal-stripe" class="gh-modal-backdrop">
    <div class="gh-modal">
        <div class="gh-modal-header">
            <h3 style="font-size:1.15rem;font-weight:900;">Pago Seguro con Tarjeta (Stripe Test)</h3>
            <button type="button" class="btn btn-outline" style="padding:0.25rem 0.6rem;" data-close-modal>✕</button>
        </div>
        <form data-demo-form="Pago simulado con Stripe confirmado (integración real en Revisión 2)">
            <div class="field"><label>Titular de la tarjeta</label><input type="text" value="{{ $user['full_name'] }}" required></div>
            <div class="field"><label>Número de tarjeta (Test Stripe)</label><input type="text" value="4242 4242 4242 4242" required></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.6rem;">
                <div class="field"><label>Caducidad</label><input type="text" value="12/28" required></div>
                <div class="field"><label>CVC</label><input type="text" value="123" required></div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Confirmar Pago</button>
        </form>
    </div>
</div>

{{-- MODAL: TARJETA REGALO --}}
<div id="modal-giftcard" class="gh-modal-backdrop">
    <div class="gh-modal">
        <div class="gh-modal-header">
            <h3 style="font-size:1.15rem;font-weight:900;">Canjear Tarjeta Regalo</h3>
            <button type="button" class="btn btn-outline" style="padding:0.25rem 0.6rem;" data-close-modal>✕</button>
        </div>
        <form data-demo-form="Saldo de Tarjeta Regalo aplicado al pedido (vista previa)">
            <div class="field"><label>Código de tarjeta regalo</label><input type="text" placeholder="Ej. GH-REGALO-50" required></div>
            <button type="submit" class="btn btn-success btn-lg" style="width:100%;">Aplicar Saldo</button>
        </form>
    </div>
</div>

{{-- MODAL: VALORAR PEDIDO --}}
<div id="modal-review" class="gh-modal-backdrop">
    <div class="gh-modal">
        <div class="gh-modal-header">
            <h3 style="font-size:1.15rem;font-weight:900;">Valorar mi pedido #1041</h3>
            <button type="button" class="btn btn-outline" style="padding:0.25rem 0.6rem;" data-close-modal>✕</button>
        </div>
        <form data-demo-form="¡Gracias! Valoración registrada (guardado en tabla review en Revisión 2)">
            <div class="field">
                <label>Puntuación</label>
                <div id="review-stars" style="display:flex;gap:0.25rem;">
                    @for($s = 1; $s <= 5; $s++)
                        <button type="button" class="star-btn lit" data-star="{{ $s }}">★</button>
                    @endfor
                </div>
            </div>
            <div class="field"><label>Comentario</label><input type="text" placeholder="¿Qué tal la comida y la rapidez?"></div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Enviar Valoración</button>
        </form>
    </div>
</div>
@endsection
