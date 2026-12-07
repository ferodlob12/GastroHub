{{-- app_web/resources/views/kitchen_kds.blade.php --}}
@extends('layouts.app')
@section('title', 'Cocina KDS — GastroHub')

@section('content')
<main class="kds-page">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:0.8rem;">
        <div>
            <span class="badge badge-orange">Vista Principal 3 · Pantalla de Cocina KDS (Tablet)</span>
            <h1 style="font-size:1.65rem;font-weight:900;margin-top:0.25rem;">Comandas de Cocina</h1>
        </div>
        <div style="display:flex;gap:0.55rem;align-items:center;flex-wrap:wrap;">
            <span class="badge badge-green" style="font-size:0.9rem;padding:0.4rem 0.85rem;">● &lt; 10 min</span>
            <span class="badge badge-amber" style="font-size:0.9rem;padding:0.4rem 0.85rem;">● 10-14 min</span>
            <span class="badge badge-red" style="font-size:0.9rem;padding:0.4rem 0.85rem;">● &gt; 14 min</span>
            <button type="button" id="kds-sound-btn" class="btn btn-ghost" style="border:1.5px solid #303b4c;">🔊 Alertas: ON</button>
            <button type="button" class="btn btn-ghost" style="border:1.5px solid #303b4c;" onclick="window.location.reload()">↻ Actualizar</button>
        </div>
    </div>

    {{-- Pestanas grandes de estacion para tocar con un dedo --}}
    <div class="kds-tabs">
        @foreach($stations as $st)
            <a href="{{ route('kitchen.kds', ['station_id' => $st->id]) }}"
               class="kds-tab {{ $activeStationId === $st->id ? 'active' : '' }}">
                {{ $st->name }}
            </a>
        @endforeach
    </div>

    @php $timers = [16, 11, 6, 4, 3, 2]; @endphp
    <section class="kds-cards">
        @foreach($lines as $idx => $line)
            @php
                $mins = $timers[$idx % count($timers)];
                $cardCls = $line->prep_status === 'ready'
                    ? 'kds-card-green'
                    : ($mins > 14 ? 'kds-card-red' : ($mins >= 10 ? 'kds-card-amber' : 'kds-card-green'));
                $timerCls = $mins > 14 ? 'badge-red' : ($mins >= 10 ? 'badge-amber' : 'badge-green');
            @endphp
            <article class="kds-card {{ $cardCls }}">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:1.2rem;font-weight:900;color:#94a3b8;">
                        PEDIDO #{{ $line->order_id }} ·
                        {{ $line->order->diningTable ? 'MESA ' . $line->order->diningTable->table_number : 'DOMICILIO' }}
                    </span>
                    <span class="badge {{ $timerCls }}" style="font-size:1.05rem;padding:0.35rem 0.8rem;">
                        ⏱ {{ $mins }} min
                    </span>
                </div>

                <div class="kds-dish-title">
                    <span style="color:#f05a1a;">{{ $line->quantity }}x</span> {{ $line->product->name }}
                </div>

                @if($line->notes)
                    <div class="kds-note">⚠ {{ strtoupper($line->notes) }}</div>
                @endif

                @if($line->prep_status === 'queued')
                    <button type="button" class="kds-big-btn" style="background:#f05a1a;color:#fff;"
                            data-line-id="{{ $line->id }}" data-next-status="preparing">
                        ▶ EMPEZAR
                    </button>
                @elseif($line->prep_status === 'preparing')
                    <button type="button" class="kds-big-btn" style="background:#128a52;color:#fff;"
                            data-line-id="{{ $line->id }}" data-next-status="ready">
                        ✓ MARCAR LISTO
                    </button>
                @else
                    <button type="button" class="kds-big-btn" style="background:#065f46;color:#d1fae5;" disabled>
                        ✓ LISTO PARA SERVIR
                    </button>
                @endif
            </article>
        @endforeach
    </section>
</main>
@endsection
