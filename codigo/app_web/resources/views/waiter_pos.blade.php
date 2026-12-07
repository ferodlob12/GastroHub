{{-- app_web/resources/views/waiter_pos.blade.php --}}
@extends('layouts.app')
@section('title', 'Sala TPV — GastroHub')

@section('content')
<main class="gh-container">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.9rem;">
        <div>
            <span class="badge badge-orange">Vista Principal 2 · TPV Táctil de Sala (Camarero)</span>
            <h1 style="font-size:1.45rem;font-weight:900;margin-top:0.2rem;">Mesas y Comandas Rápidas</h1>
        </div>
        <div style="display:flex;gap:0.5rem;">
            <span class="badge badge-green">● Libre</span>
            <span class="badge badge-orange">● En cocina</span>
            <span class="badge badge-blue">● Nuevo QR</span>
        </div>
    </div>

    {{-- Mapa tactil de mesas con colores claros --}}
    <section class="pos-tables">
        @foreach($tables as $tbl)
            @php
                $ord = $orders->first(fn($o) => $o->dining_table_id === $tbl->id && $o->status !== 'delivered');
                $cls = !$ord ? 'pos-table-free' : ($ord->source_channel === 'qr' ? 'pos-table-qr' : 'pos-table-busy');
            @endphp
            <button type="button" class="pos-table-btn {{ $cls }}">
                <div style="display:flex;justify-content:space-between;width:100%;align-items:center;">
                    <span style="font-size:1.25rem;font-weight:900;">MESA {{ str_pad($tbl->table_number, 2, '0', STR_PAD_LEFT) }}</span>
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
                                <button type="button" class="btn btn-success">✓ ACEPTAR</button>
                                <button type="button" class="btn btn-danger">✕</button>
                            </div>
                        @elseif($ord->delivery_type !== 'delivery')
                            <button type="button" class="btn btn-primary">COBRAR MESA</button>
                        @else
                            <span class="badge badge-green">LISTO REPARTO</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </section>

        {{-- Comandero tactil de 1 toque para camareros --}}
        <aside class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.6rem;">
                <h2 style="font-size:1.15rem;font-weight:900;">Comanda Rápida</h2>
                <span class="badge badge-orange">MESA 02</span>
            </div>

            <div class="pos-pad-grid">
                @foreach($categories->flatMap->products->take(6) as $prod)
                    <button type="button" class="pos-dish-tile">
                        <div style="font-size:0.94rem;">{{ $prod->name }}</div>
                        <div style="color:#f05a1a;font-size:1rem;margin-top:0.2rem;">{{ number_format($prod->price, 2, ',', '.') }} €</div>
                    </button>
                @endforeach
            </div>

            <div style="background:#f8fafc;border:2px solid #dce2ec;border-radius:10px;padding:0.75rem;margin-bottom:0.8rem;">
                <div style="display:flex;justify-content:space-between;font-weight:700;margin-bottom:0.25rem;">
                    <span>1x Pizza Margherita · 2x Cola Zero</span>
                    <strong style="color:#f05a1a;font-size:1.1rem;">15,30 €</strong>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.45rem;margin-bottom:0.7rem;">
                <button type="button" class="btn btn-outline">EFECTIVO</button>
                <button type="button" class="btn btn-primary">TARJETA</button>
                <button type="button" class="btn btn-outline">REGALO</button>
            </div>

            <button type="button" class="btn btn-success btn-lg" style="width:100%;">
                ENVIAR A COCINA
            </button>
        </aside>
    </div>
</main>
@endsection
