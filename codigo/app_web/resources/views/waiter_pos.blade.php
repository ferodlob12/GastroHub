{{-- app_web/resources/views/waiter_pos.blade.php --}}
@extends('layouts.app')
@section('title', 'Sala TPV — GastroHub')

@section('content')
<main class="gh-container">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.9rem;flex-wrap:wrap;gap:0.7rem;">
        <div>
            <span class="badge badge-orange">Vista Principal 2 · TPV Táctil de Sala (Camarero)</span>
            <h1 style="font-size:1.45rem;font-weight:900;margin-top:0.2rem;">Mesas y Comandas de Sala</h1>
        </div>
        <div style="display:flex;gap:0.5rem;align-items:center;">
            <span class="badge badge-green">● Libre</span>
            <span class="badge badge-orange">● Ocupada</span>
        </div>
    </div>

    {{-- 1) Mapa tactil de mesas: solo Libre / Ocupada --}}
    <section class="pos-tables">
        @foreach($tables as $idx => $tbl)
            @php
                $ord = $orders->first(fn($o) => (int) $o->dining_table_id === (int) $tbl->id);
                $cls = $ord ? 'pos-table-busy' : 'pos-table-free';
                $label = 'MESA ' . str_pad($tbl->table_number, 2, '0', STR_PAD_LEFT);
            @endphp
            <button type="button"
                    class="pos-table-btn {{ $cls }} {{ $idx === 0 ? 'selected' : '' }}"
                    data-select-table-id="{{ $tbl->id }}"
                    data-select-table-label="{{ $label }}">
                <div style="display:flex;justify-content:space-between;width:100%;align-items:center;">
                    <span style="font-size:1.25rem;font-weight:900;">{{ $label }}</span>
                    <span style="font-size:0.85rem;font-weight:800;">{{ $tbl->capacity }} pax</span>
                </div>
                <div style="display:flex;justify-content:space-between;width:100%;align-items:center;margin-top:0.2rem;">
                    <span style="font-size:0.92rem;font-weight:800;">
                        {{ $ord ? 'OCUPADA' : 'LIBRE' }}
                    </span>
                    @if($ord)
                        <span style="font-size:1.1rem;font-weight:900;">{{ number_format($ord->total_amount, 2, ',', '.') }} €</span>
                    @endif
                </div>
            </button>
        @endforeach
    </section>

    <div class="pos-split">
        {{-- Mesas ocupadas y pedidos activos exclusivamente de sala (dine_in) --}}
        <section class="card">
            <h2 style="font-size:1.15rem;font-weight:900;margin-bottom:0.85rem;">Pedidos Activos en Sala</h2>

            <div id="pos-orders-list">
                @forelse($orders as $ord)
                    @php
                        $tblNum = $ord->diningTable ? str_pad($ord->diningTable->table_number, 2, '0', STR_PAD_LEFT) : '--';
                        $tblLabel = 'MESA ' . $tblNum;
                    @endphp
                    <div class="pos-order-row">
                        <div>
                            <div style="display:flex;gap:0.45rem;align-items:center;margin-bottom:0.3rem;flex-wrap:wrap;">
                                <strong style="font-size:1.1rem;">#{{ $ord->id }}</strong>
                                <span class="badge badge-orange">{{ $tblLabel }}</span>
                                <span class="badge badge-blue">{{ $ord->lines->sum('quantity') }} uds.</span>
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

                        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:0.45rem;min-width:170px;">
                            <strong style="font-size:1.2rem;">{{ number_format($ord->total_amount, 2, ',', '.') }} €</strong>
                            <div style="display:flex;gap:0.4rem;flex-wrap:wrap;justify-content:flex-end;">
                                @if($ord->diningTable)
                                    <button type="button"
                                            class="btn btn-outline"
                                            style="padding:0.45rem 0.75rem;font-size:0.82rem;"
                                            data-select-table-id="{{ $ord->dining_table_id }}"
                                            data-select-table-label="{{ $tblLabel }}">
                                        + Ronda
                                    </button>
                                @endif
                                <button type="button"
                                        class="btn btn-primary"
                                        style="padding:0.45rem 0.85rem;font-size:0.84rem;"
                                        data-charge-order-id="{{ $ord->id }}"
                                        data-charge-table-label="{{ $tblLabel }}"
                                        data-charge-total="{{ number_format($ord->total_amount, 2, '.', '') }}">
                                    COBRAR MESA
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <p style="color:#5c6678;font-size:0.94rem;">No hay mesas ocupadas en este momento. Selecciona una mesa libre para tomar comanda.</p>
                @endforelse
            </div>
        </section>

        {{-- 2) Comandero tactil: cuenta acumulada (si ocupada) + pestanas por categoria + nota + 3) ENVIAR A COCINA --}}
        <aside class="card" id="pos-comandero">
            @php
                $firstTable = $tables->first();
                $firstLabel = $firstTable ? 'MESA ' . str_pad($firstTable->table_number, 2, '0', STR_PAD_LEFT) : 'SIN MESA';
            @endphp
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
                <h2 id="pos-comandero-title" style="font-size:1.15rem;font-weight:900;">Nueva Comanda</h2>
                <span id="pos-active-target" class="badge badge-orange" style="font-size:0.88rem;">{{ $firstLabel }}</span>
            </div>

            {{-- Bloque de cuenta acumulada cuando la mesa seleccionada ya esta ocupada --}}
            <div id="pos-existing-bill" class="pos-existing-bill" style="display:none;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.45rem;">
                    <strong id="pos-existing-bill-title" style="font-size:0.92rem;color:#9a3412;">Cuenta acumulada</strong>
                    <button type="button" id="pos-existing-charge-btn" class="btn btn-primary" style="padding:0.3rem 0.7rem;font-size:0.78rem;">
                        COBRAR MESA
                    </button>
                </div>
                <div id="pos-existing-bill-lines"></div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:0.45rem;padding-top:0.4rem;border-top:1.5px solid #fdba74;font-weight:900;font-size:0.95rem;">
                    <span>Total acumulado en mesa</span>
                    <span id="pos-existing-bill-total" style="color:#9a3412;">0,00 €</span>
                </div>
            </div>

            {{-- Pestanas de categorias para navegar toda la carta --}}
            <div class="pos-cat-tabs" role="tablist">
                @foreach($categories as $cIdx => $cat)
                    <button type="button"
                            class="pos-cat-tab {{ $cIdx === 0 ? 'active' : '' }}"
                            data-pos-cat-tab="pos-cat-{{ $cat->id }}">
                        {{ $cat->name }}
                    </button>
                @endforeach
            </div>

            {{-- Teclado de platos agrupado por categoria --}}
            @foreach($categories as $cIdx => $cat)
                <div id="pos-cat-{{ $cat->id }}" class="pos-pad-grid pos-cat-panel {{ $cIdx === 0 ? 'active' : '' }}">
                    @foreach($cat->products as $prod)
                        <button type="button" class="pos-dish-tile"
                                data-pos-add-id="{{ $prod->id }}"
                                data-pos-add-name="{{ $prod->name }}"
                                data-pos-add-price="{{ $prod->price }}">
                            <div style="font-size:0.92rem;">{{ $prod->name }}</div>
                            <div style="color:#f05a1a;font-size:1rem;margin-top:0.2rem;">+ {{ number_format($prod->price, 2, ',', '.') }} €</div>
                        </button>
                    @endforeach
                </div>
            @endforeach

            {{-- Resumen de la nueva comanda o ronda a enviar --}}
            <div style="background:#f8fafc;border:2px solid #dce2ec;border-radius:10px;padding:0.75rem;margin-bottom:0.7rem;">
                <div id="pos-ticket-items">
                    <p style="font-size:0.86rem;color:#5c6678;">Toca productos arriba para añadirlos a esta comanda.</p>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:0.55rem;padding-top:0.45rem;border-top:2px solid #dce2ec;">
                    <strong id="pos-ticket-total-label">Total comanda</strong>
                    <strong id="pos-ticket-total" style="color:#f05a1a;font-size:1.18rem;">0,00 €</strong>
                </div>
            </div>

            <div class="field" style="margin-bottom:0.75rem;">
                <input id="pos-order-note" type="text" placeholder="Nota opcional para cocina (ej. Sin cebolla, muy crujiente...)">
            </div>

            <button type="button" id="pos-send-kitchen" class="btn btn-success btn-lg" style="width:100%;">
                ENVIAR A COCINA
            </button>
        </aside>
    </div>
</main>

<script id="pos-tables-data" type="application/json">@json($tableOrdersMap)</script>

{{-- MODAL: COBRAR MESA Y LIBERARLA --}}
<div id="modal-charge-table" class="gh-modal-backdrop">
    <div class="gh-modal">
        <div class="gh-modal-header">
            <h3 id="charge-modal-title" style="font-size:1.15rem;font-weight:900;">Cobrar Mesa</h3>
            <button type="button" class="btn btn-outline" style="padding:0.25rem 0.6rem;" data-close-modal>✕</button>
        </div>

        <div style="background:#f8fafc;border:2px solid #dce2ec;border-radius:10px;padding:0.9rem;margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center;">
            <span style="font-weight:700;color:#5c6678;">Importe total a cobrar</span>
            <strong id="charge-modal-total" style="font-size:1.4rem;color:#f05a1a;">0,00 €</strong>
        </div>

        <div class="field">
            <label>Método de pago</label>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.45rem;">
                <button type="button" class="btn btn-outline" data-charge-method="cash">Efectivo</button>
                <button type="button" class="btn btn-primary" data-charge-method="card_pos">Tarjeta</button>
                <button type="button" class="btn btn-outline" data-charge-method="gift_card">Regalo</button>
            </div>
        </div>

        <button type="button" id="btn-confirm-charge" class="btn btn-success btn-lg" style="width:100%;margin-top:0.5rem;">
            Confirmar Cobro y Liberar Mesa
        </button>
    </div>
</div>
@endsection
