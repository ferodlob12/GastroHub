{{-- app_web/resources/views/admin_panel.blade.php --}}
@extends('layouts.app')
@section('title', 'Administración — GastroHub')

@section('content')
<main class="gh-container">
    <span class="badge badge-orange">Panel de Administración</span>
    <h1 style="font-size:1.5rem;font-weight:900;margin:0.25rem 0 1rem;">Gestión del Negocio — {{ $user['business_name'] }}</h1>

    <div class="driver-kpis">
        <div class="kpi-box">
            <div class="kpi-label">Ventas registradas</div>
            <div class="kpi-val" style="color:#f05a1a;">{{ number_format($revenueTotal, 2, ',', '.') }} €</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Pedidos totales</div>
            <div class="kpi-val">{{ $ordersCount }}</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Empleados</div>
            <div class="kpi-val">{{ $employees->count() }}</div>
        </div>
    </div>

    <section class="card">
        <h2 style="font-size:1.15rem;font-weight:900;margin-bottom:0.8rem;">Plantilla del Establecimiento</h2>
        <table style="width:100%;border-collapse:collapse;font-size:0.92rem;">
            <thead>
                <tr style="border-bottom:2px solid #dce2ec;text-align:left;">
                    <th style="padding:0.55rem;">Nombre</th>
                    <th style="padding:0.55rem;">Correo</th>
                    <th style="padding:0.55rem;">Rol</th>
                    <th style="padding:0.55rem;">Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach($employees as $emp)
                <tr style="border-bottom:1px solid #eef2f6;">
                    <td style="padding:0.6rem;"><strong>{{ $emp->full_name }}</strong></td>
                    <td style="padding:0.6rem;">{{ $emp->email }}</td>
                    <td style="padding:0.6rem;"><span class="badge badge-blue">{{ $emp->role }}</span></td>
                    <td style="padding:0.6rem;">
                        <span class="badge {{ $emp->is_active ? 'badge-green' : 'badge-red' }}">
                            {{ $emp->is_active ? 'Activo' : 'Desactivado' }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </section>
</main>
@endsection
