{{-- app_web/resources/views/driver_route.blade.php --}}
@extends('layouts.app')
@section('title', 'Reparto — GastroHub')

@section('content')
<main class="gh-container">
    @php
        $stops = $route ? $route->stops : collect();
        $km = $route ? (float) $route->total_km : 4.8;
        $rate = (float) ($user['commission_per_km'] ?: 0.65);
        $commission = $km * $rate;
    @endphp

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:0.8rem;">
        <div>
            <span class="badge badge-orange">Vista Principal 4 · Panel de Reparto (Móvil / Tablet)</span>
            <h1 style="font-size:1.5rem;font-weight:900;margin-top:0.2rem;">Mi Ruta Optimizada</h1>
        </div>
        <div style="display:flex;gap:0.55rem;flex-wrap:wrap;">
            <button type="button" class="btn btn-outline btn-lg" data-open-modal="modal-pick-orders">+ Seleccionar pedidos (máx. 6)</button>
            <button type="button" id="driver-start-btn" class="btn btn-primary btn-lg">▶ SALIR A REPARTO</button>
        </div>
    </div>

    <div class="driver-kpis">
        <div class="kpi-box">
            <div class="kpi-label">Paradas seleccionadas</div>
            <div class="kpi-val">{{ $stops->count() }} / 6 máx.</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Distancia total (OpenRouteService)</div>
            <div class="kpi-val" style="color:#1d4ed8;">{{ number_format($km, 2, ',', '.') }} km</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Comisión de esta ruta ({{ number_format($rate, 2, ',', '.') }} €/km)</div>
            <div class="kpi-val" style="color:#128a52;">{{ number_format($commission, 2, ',', '.') }} €</div>
        </div>
    </div>

    <div class="pos-split">
        <section class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.7rem;">
                <h2 style="font-size:1.15rem;font-weight:900;">Mapa de Ruta (Leaflet · OpenStreetMap)</h2>
                <span class="badge badge-blue">Marchena (Sevilla)</span>
            </div>
            <div style="border-radius:12px;overflow:hidden;border:2px solid #dce2ec;">
                <svg viewBox="0 0 760 390" style="width:100%;height:355px;display:block;">
                    <rect width="760" height="390" fill="#eef2e6"/>
                    <path d="M0 90 L760 115 M0 205 L760 190 M0 320 L760 295" stroke="#ffffff" stroke-width="14"/>
                    <path d="M135 0 L165 390 M355 0 L330 390 M575 0 L610 390" stroke="#ffffff" stroke-width="14"/>
                    <path d="M40 355 Q360 245 720 55" stroke="#fde68a" stroke-width="18" fill="none"/>
                    <rect x="195" y="122" width="115" height="60" rx="8" fill="#d9ead3"/>
                    <text x="252" y="156" text-anchor="middle" font-size="11" fill="#3f6212" font-weight="700">Plaza Ducal</text>

                    <polyline points="345,200 465,125 565,240 190,300 345,200" fill="none" stroke="#f05a1a" stroke-width="5" stroke-dasharray="10 5"/>
                    <polyline points="345,200 465,125 565,240 190,300" fill="none" stroke="#1d4ed8" stroke-width="4.5"/>

                    <circle cx="345" cy="200" r="18" fill="#161b22" stroke="#fff" stroke-width="3"/>
                    <text x="345" y="205" text-anchor="middle" fill="#fff" font-size="12" font-weight="800">HQ</text>
                    <rect x="275" y="223" width="140" height="22" rx="5" fill="#161b22"/>
                    <text x="345" y="238" text-anchor="middle" fill="#fff" font-size="11" font-weight="700">Local: La Plaza</text>

                    <circle cx="465" cy="125" r="16" fill="#f05a1a" stroke="#fff" stroke-width="3"/>
                    <text x="465" y="130" text-anchor="middle" fill="#fff" font-size="13" font-weight="800">1</text>
                    <rect x="405" y="83" width="155" height="22" rx="5" fill="#fff" stroke="#cbd5e1"/>
                    <text x="482" y="98" text-anchor="middle" fill="#161b22" font-size="11" font-weight="700">1. C/ Santa Clara 42</text>

                    <circle cx="565" cy="240" r="16" fill="#f05a1a" stroke="#fff" stroke-width="3"/>
                    <text x="565" y="245" text-anchor="middle" fill="#fff" font-size="13" font-weight="800">2</text>
                    <rect x="500" y="200" width="160" height="22" rx="5" fill="#fff" stroke="#cbd5e1"/>
                    <text x="580" y="215" text-anchor="middle" fill="#161b22" font-size="11" font-weight="700">2. C/ Madre Carmen 8</text>

                    <circle cx="190" cy="300" r="16" fill="#f05a1a" stroke="#fff" stroke-width="3"/>
                    <text x="190" y="305" text-anchor="middle" fill="#fff" font-size="13" font-weight="800">3</text>
                    <rect x="95" y="323" width="190" height="22" rx="5" fill="#fff" stroke="#cbd5e1"/>
                    <text x="190" y="338" text-anchor="middle" fill="#161b22" font-size="11" font-weight="700">3. Av. Santos Ruano 15</text>
                </svg>
            </div>
        </section>

        <aside class="card">
            <h2 style="font-size:1.15rem;font-weight:900;margin-bottom:0.8rem;">Orden de Entregas</h2>
            @foreach($stops as $stop)
                <div style="border:2px solid #dce2ec;border-radius:12px;padding:0.9rem;margin-bottom:0.75rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span class="badge badge-orange" style="font-size:0.86rem;">PARADA {{ $stop->stop_order }} · Pedido #{{ $stop->order_id }}</span>
                        <strong style="color:#1d4ed8;">+{{ number_format($stop->estimated_km, 2, ',', '.') }} km</strong>
                    </div>
                    <div style="font-size:1rem;font-weight:800;margin:0.4rem 0 0.2rem;">
                        {{ $stop->order->delivery_address }}
                    </div>
                    <div style="font-size:0.86rem;color:#5c6678;margin-bottom:0.65rem;">
                        {{ $stop->order->customer->full_name }} · <strong>{{ number_format($stop->order->total_amount, 2, ',', '.') }} €</strong>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1.6fr;gap:0.45rem;">
                        <button type="button" class="btn btn-outline" data-toast="Abriendo navegación GPS hacia {{ $stop->order->delivery_address }}">🗺 Navegar</button>
                        <button type="button" class="btn btn-success" data-driver-deliver="Pedido #{{ $stop->order_id }}">✓ ENTREGADO</button>
                    </div>
                </div>
            @endforeach
        </aside>
    </div>
</main>

{{-- MODAL: SELECCIONAR PEDIDOS LISTOS (HASTA 6) --}}
<div id="modal-pick-orders" class="gh-modal-backdrop">
    <div class="gh-modal">
        <div class="gh-modal-header">
            <h3 style="font-size:1.15rem;font-weight:900;">Pedidos Listos para Reparto (máx. 6)</h3>
            <button type="button" class="btn btn-outline" style="padding:0.25rem 0.6rem;" data-close-modal>✕</button>
        </div>
        <form data-demo-form="Ruta recalculada con OpenRouteService (vista previa)">
            @foreach($stops as $stop)
                <label style="display:flex;justify-content:space-between;align-items:center;padding:0.65rem;border:1.5px solid #dce2ec;border-radius:10px;margin-bottom:0.5rem;cursor:pointer;">
                    <span><input type="checkbox" checked style="margin-right:0.5rem;"> <strong>#{{ $stop->order_id }}</strong> · {{ $stop->order->delivery_address }}</span>
                    <span class="badge badge-green">Listo</span>
                </label>
            @endforeach
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:0.5rem;">Optimizar Ruta</button>
        </form>
    </div>
</div>
@endsection
