{{-- app_web/resources/views/customer_menu.blade.php --}}
@extends('layouts.app')
@section('title', 'Pedir Online — GastroHub')

@section('content')
<main class="gh-container">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:0.8rem;">
        <div>
            <span class="badge badge-orange">Vista Principal 1 · Pedir Online (Domicilio / Recoger)</span>
            <h1 style="font-size:1.55rem;font-weight:900;margin-top:0.25rem;">{{ $business->name }}</h1>
        </div>
        <div style="display:flex;gap:0.45rem;" data-mode-group>
            <button type="button" class="btn btn-primary" data-delivery-mode="delivery">A domicilio</button>
            <button type="button" class="btn btn-outline" data-delivery-mode="takeaway">Para recoger</button>
        </div>
    </div>

    {{-- Seguimiento real del pedido (solo visible cuando el cliente tiene un pedido real activo o entregado sin valorar) --}}
    @if($activeOrder)
        @php
            $statusLabels = [
                'pending' => 'Pendiente',
                'accepted' => 'Aceptado',
                'preparing' => 'En cocina',
                'ready' => 'Listo',
                'out_for_delivery' => 'En reparto',
                'delivered' => 'Entregado',
            ];
            $isTakeaway = $activeOrder->delivery_type === 'takeaway';
            $steps = $isTakeaway
                ? [
                    'pending' => '1. Pendiente',
                    'accepted' => '2. Aceptado',
                    'preparing' => '3. En cocina',
                    'ready' => '4. Listo',
                    'delivered' => '5. Entregado',
                ]
                : [
                    'pending' => '1. Pendiente',
                    'accepted' => '2. Aceptado',
                    'preparing' => '3. En cocina',
                    'ready' => '4. Listo',
                    'out_for_delivery' => '5. En reparto',
                    'delivered' => '6. Entregado',
                ];
            $stepKeys = array_keys($steps);
            $currentIndex = array_search($activeOrder->status, $stepKeys, true);
            if ($currentIndex === false) {
                $currentIndex = 0;
            }
        @endphp
        <section class="card" style="margin-bottom:1rem;border-left:5px solid #f05a1a;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;">
                <div>
                    <strong>Tu pedido #{{ $activeOrder->id }} · {{ $isTakeaway ? 'Para recoger' : 'A domicilio' }}</strong>
                    @if(!$isTakeaway && $activeOrder->delivery_address)
                        <span style="font-size:0.84rem;color:#5c6678;margin-left:0.4rem;">({{ $activeOrder->delivery_address }})</span>
                    @endif
                </div>
                <div style="display:flex;gap:0.5rem;align-items:center;">
                    <span class="badge badge-green">Estado actual: {{ $statusLabels[$activeOrder->status] ?? $activeOrder->status }}</span>
                    @if($activeOrder->status === 'delivered' && !$activeOrder->review)
                        <button type="button" class="btn btn-outline" style="padding:0.35rem 0.7rem;font-size:0.8rem;" data-open-modal="modal-review">★ Valorar pedido</button>
                    @endif
                </div>
            </div>
            <div class="stepper {{ $isTakeaway ? 'stepper-5' : '' }}">
                @foreach($steps as $code => $label)
                    @php
                        $idx = array_search($code, $stepKeys, true);
                        $cls = $idx < $currentIndex ? 'step-done' : ($idx === $currentIndex ? 'step-now' : '');
                    @endphp
                    <div class="step-box {{ $cls }}">{{ $label }}</div>
                @endforeach
            </div>
        </section>
    @endif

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
                                <button type="button" class="btn btn-primary" style="width:100%;"
                                        data-cart-add-id="{{ $prod->id }}"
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

        <aside class="card" id="client-order-panel">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.8rem;">
                <h3 style="font-size:1.15rem;font-weight:900;">Tu Pedido</h3>
                <span id="client-mode-badge" class="badge badge-orange">A domicilio</span>
            </div>

            {{-- Direccion de entrega (visible solo en modo A domicilio) --}}
            <div id="client-delivery-address-wrap" class="field">
                <label for="client-delivery-address">Dirección de entrega</label>
                <input id="client-delivery-address" type="text"
                       value="{{ $customer->delivery_address ?? '' }}"
                       placeholder="Calle, número, piso y localidad">
            </div>

            <div id="client-cart-items">
                <p style="font-size:0.88rem;color:#5c6678;padding:0.5rem 0;">Tu carrito está vacío. Añade platos desde la carta.</p>
            </div>

            <div class="field" style="margin-top:0.8rem;">
                <label for="client-order-note">Notas para el pedido (opcional)</label>
                <input id="client-order-note" type="text" placeholder="Ej. Llamar al telefonillo, sin cebolla...">
            </div>

            <div class="field" style="margin-top:0.8rem;">
                <label for="client-coupon">Cupón de descuento</label>
                <div style="display:flex;gap:0.45rem;">
                    <input id="client-coupon" type="text" placeholder="Ej. BIENVENIDA10">
                    <button type="button" id="client-apply-coupon" class="btn btn-outline">Aplicar</button>
                </div>
            </div>

            <div id="client-discount-row" style="display:none;justify-content:space-between;color:#128a52;font-weight:800;margin-bottom:0.4rem;">
                <span id="client-discount-label">Descuento</span><span id="client-cart-discount">-0,00 €</span>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:1.2rem;font-weight:900;margin-bottom:1rem;">
                <span>Total</span><span id="client-cart-total" style="color:#f05a1a;">0,00 €</span>
            </div>

            <button type="button" id="client-open-stripe" class="btn btn-primary btn-lg" style="width:100%;margin-bottom:0.55rem;" data-open-modal="modal-stripe">Pagar online (Stripe)</button>
            <button type="button" id="client-open-giftcard" class="btn btn-outline" style="width:100%;" data-open-modal="modal-giftcard">Usar Tarjeta Regalo</button>
        </aside>
    </div>
</main>

<script id="client-promos-data" type="application/json">@json($promotions)</script>

{{-- MODAL: PAGO STRIPE (MODO TEST) --}}
<div id="modal-stripe" class="gh-modal-backdrop">
    <div class="gh-modal">
        <div class="gh-modal-header">
            <h3 style="font-size:1.15rem;font-weight:900;">Pago Seguro con Tarjeta (Stripe Test)</h3>
            <button type="button" class="btn btn-outline" style="padding:0.25rem 0.6rem;" data-close-modal>✕</button>
        </div>
        <form id="form-stripe-pay" onsubmit="return false;">
            <div class="field"><label>Titular de la tarjeta</label><input type="text" value="{{ $user['full_name'] }}"></div>
            <div class="field"><label>Número de tarjeta (Test Stripe)</label><input type="text" value="4242 4242 4242 4242"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.6rem;">
                <div class="field"><label>Caducidad</label><input type="text" value="12/28"></div>
                <div class="field"><label>CVC</label><input type="text" value="123"></div>
            </div>
            <button type="button" id="btn-confirm-stripe" class="btn btn-primary btn-lg" style="width:100%;">Confirmar Pago</button>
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
        <form id="form-giftcard-pay" onsubmit="return false;">
            <div class="field"><label for="client-giftcard-code">Código de tarjeta regalo</label><input id="client-giftcard-code" type="text" placeholder="Ej. GH-GIFT-2026-ABCD"></div>
            <button type="button" id="btn-confirm-giftcard" class="btn btn-success btn-lg" style="width:100%;">Aplicar Saldo y Pedir</button>
        </form>
    </div>
</div>

{{-- MODAL: VALORAR PEDIDO (solo si el pedido real esta entregado y sin valorar) --}}
@if($activeOrder && $activeOrder->status === 'delivered' && !$activeOrder->review)
<div id="modal-review" class="gh-modal-backdrop">
    <div class="gh-modal">
        <div class="gh-modal-header">
            <h3 style="font-size:1.15rem;font-weight:900;">Valorar mi pedido #{{ $activeOrder->id }}</h3>
            <button type="button" class="btn btn-outline" style="padding:0.25rem 0.6rem;" data-close-modal>✕</button>
        </div>
        <form id="form-review" data-order-id="{{ $activeOrder->id }}" onsubmit="return false;">
            <div class="field">
                <label>Puntuación</label>
                <div id="review-stars" style="display:flex;gap:0.25rem;">
                    @for($s = 1; $s <= 5; $s++)
                        <button type="button" class="star-btn lit" data-star="{{ $s }}">★</button>
                    @endfor
                </div>
            </div>
            <div class="field"><label for="review-comment">Comentario</label><input id="review-comment" type="text" placeholder="¿Qué tal la comida y la rapidez?"></div>
            <button type="button" id="btn-submit-review" class="btn btn-primary btn-lg" style="width:100%;">Enviar Valoración</button>
        </form>
    </div>
</div>
@endif
@endsection
