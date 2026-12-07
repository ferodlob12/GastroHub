{{-- app_web/resources/views/waiter_pos.blade.php --}}
@extends('layouts.app')
@section('title', 'Sala TPV — GastroHub')

@section('content')
<main class="gh-container">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.9rem;flex-wrap:wrap;gap:0.7rem;">
        <div>
            <span class="badge badge-orange">Vista Principal 2 · TPV Táctil de Sala (Camarero)</span>
            <h1 style="font-size:1.45rem;font-weight:900;margin-top:0.2rem;">Mesas y Comandas Rápidas</h1>
        </div>
        <div style="display:flex;gap:0.5rem;align-items:center;">
            <span class="badge badge-green">● Libre</span>
            <span class="badge badge-orange">● En cocina</span>
            <span class="badge badge-blue">● Nuevo QR</span>
        </div>
    </div>

    {{-- Mapa tactil de mesas: al tocar una mesa se selecciona para tomar comanda --}}
    <section class="pos-tables">
        @foreach($tables as $idx => $tbl)
            @php
                $ord = $orders->first(fn($o) => $o->dining_table_id === $tbl->id && $o->status !== 'delivered');
                $cls = !$ord ? 'pos-table-free' : ($ord->source_channel === 'qr' ? 'pos-table-qr' : 'pos-table-busy');
                $label = 'MESA ' . str_pad($tbl->table_number, 2, '0', STR_PAD_LEFT);
            @endphp
            <button type="button" class="pos-table-btn {{ $cls }} {{ $idx === 1 ? 'selected' : '' }}" data-select-table="{{ $label }}">
                <div style="display:flex;justify-content:space-between;width:100%;align-items:center;">
                    <span style="font-size:1.25rem;font-weight:900;">{{ $label }}</span>
                    <span style="font-size:0.85rem;font-weight:800;">{{ $tbl->capacity }} pax</span>
                </div>
                <div style="display:flex;justify-content:space-between;width:100%;align-items:center;margin-top:0.2rem;">
                    <span style="font-size:0.92rem;font-weight:800;">
                        {{ !$ord ? 'LIBRE' : ($ord->source_channel === 'qr' ? 'NUEVO QR' : 'EN COCINA') }}
                    </span>
                    @if($ord)
                        <span style="font-size:1.1rem;font-weight:900;">{{ number_format($ord->total_amount, 2, ',', '.') }} €</span>
                    @endif
                </div>
            </button>
        @endforeach
    </section>

    <div class="pos-split">
        {{-- Cola tactil de pedidos entrantes y activos --}}
        <section class="card">
            <h2 style="font-size:1.15rem;font-weight:900;margin-bottom:0.85rem;">Pedidos Activos (Sala · QR · Web)</h2>

            <div id="pos-orders-list">
                @foreach($orders->take(4) as $ord)
                    <div class="pos-order-row">
                        <div>
                            <div style="display:flex;gap:0.45rem;align-items:center;margin-bottom:0.3rem;">
                                <strong style="font-size:1.1rem;">#{{ $ord->id }}</strong>
                                <span class="badge badge-blue">{{ strtoupper($ord->source_channel) }}</span>
                                @if($ord->diningTable)
                                    <span class="badge badge-orange">Mesa {{ $ord->diningTable->table_number }}</span>
                                @else
                                    <span class="badge badge-green">Domicilio</span>
                                @endif
                            </div>
                            <div style="font-size:0.94rem;font-weight:700;">
                                @foreach($ord->lines as $l)
                                    {{ $l->quantity }}x {{ $l->product->name }}@if(!$loop->last) · @endif
                                @endforeach
                            </div>
                            @if($ord->notes)
                                <div style="font-size:0.84rem;color:#d1480e;font-weight:700;margin-top:0.2rem;">Nota: {{ $ord->notes }}</div>
                            @endif
                        </div>

                        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:0.45rem;min-width:165px;">
                            <strong style="font-size:1.2rem;">{{ number_format($ord->total_amount, 2, ',', '.') }} €</strong>
                            @if($ord->status === 'pending')
                                <div style="display:flex;gap:0.4rem;">
                                    <button type="button" class="btn btn-success" data-toast="Pedido #{{ $ord->id }} aceptado y enviado a Cocina KDS (vista previa)">✓ ACEPTAR</button>
                                    <button type="button" class="btn btn-danger" data-toast="Pedido #{{ $ord->id }} rechazado (vista previa)">✕</button>
                                </div>
                            @elseif($ord->delivery_type !== 'delivery')
                                <button type="button" class="btn btn-primary" data-toast="Cobro de Mesa registrado: {{ number_format($ord->total_amount, 2, ',', '.') }} € (vista previa)">COBRAR MESA</button>
                            @else
                                <span class="badge badge-green">LISTO REPARTO</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Comandero tactil interactivo: elegir canal/mesa, tocar platos, nota y enviar --}}
        <aside class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.6rem;">
                <h2 style="font-size:1.15rem;font-weight:900;">Nueva Comanda</h2>
                <span id="pos-active-target" class="badge badge-orange" style="font-size:0.88rem;">MESA 02</span>
            </div>

            {{-- Selector de canal rapido (Mesa / Barra / Telefono) --}}
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.4rem;margin-bottom:0.7rem;">
                <button type="button" class="btn btn-primary" style="padding:0.45rem;font-size:0.82rem;" data-pos-channel="MESA 02">Mesa</button>
                <button type="button" class="btn btn-outline" style="padding:0.45rem;font-size:0.82rem;" data-pos-channel="BARRA">Barra</button>
                <button type="button" class="btn btn-outline" style="padding:0.45rem;font-size:0.82rem;" data-pos-channel="TELÉFONO">Teléfono</button>
            </div>

            {{-- Teclado de platos: tocar suma al ticket --}}
            <div class="pos-pad-grid">
                @foreach($categories->flatMap->products->take(6) as $prod)
                    <button type="button" class="pos-dish-tile"
                            data-pos-add-name="{{ $prod->name }}"
                            data-pos-add-price="{{ $prod->price }}">
                        <div style="font-size:0.92rem;">{{ $prod->name }}</div>
                        <div style="color:#f05a1a;font-size:1rem;margin-top:0.2rem;">+ {{ number_format($prod->price, 2, ',', '.') }} €</div>
                    </button>
                @endforeach
            </div>

            {{-- Resumen dinamico del ticket --}}
            <div style="background:#f8fafc;border:2px solid #dce2ec;border-radius:10px;padding:0.75rem;margin-bottom:0.7rem;">
                <div id="pos-ticket-items">
                    <div style="color:#5c6678;font-size:0.86rem;font-weight:600;">Toca cualquier plato arriba para añadirlo a la comanda.</div>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:0.55rem;padding-top:0.45rem;border-top:2px solid #dce2ec;">
                    <strong>Total comanda</strong>
                    <strong id="pos-ticket-total" style="color:#f05a1a;font-size:1.18rem;">0,00 €</strong>
                </div>
            </div>

            <div class="field" style="margin-bottom:0.7rem;">
                <input id="pos-order-note" type="text" placeholder="Nota para cocina (ej. Sin cebolla, muy crujiente...)">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.45rem;margin-bottom:0.7rem;">
                <button type="button" class="btn btn-outline" data-pos-pay="EFECTIVO">EFECTIVO</button>
                <button type="button" class="btn btn-primary" data-pos-pay="TARJETA">TARJETA</button>
                <button type="button" class="btn btn-outline" data-pos-pay="REGALO">REGALO</button>
            </div>

            <button type="button" id="pos-send-kitchen" class="btn btn-success btn-lg" style="width:100%;">
                ENVIAR A COCINA
            </button>
        </aside>
    </div>
</main>
@endsection
