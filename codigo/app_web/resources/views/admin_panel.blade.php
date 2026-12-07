{{-- app_web/resources/views/admin_panel.blade.php --}}
@extends('layouts.app')
@section('title', 'Administración — GastroHub')

@section('content')
<main class="gh-container">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.8rem;margin-bottom:1rem;">
        <div>
            <span class="badge badge-orange">Panel de Administración</span>
            <h1 style="font-size:1.5rem;font-weight:900;margin-top:0.25rem;">Gestión del Negocio — {{ $user['business_name'] }}</h1>
        </div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary" data-open-modal="modal-employee">+ Nuevo Empleado</button>
            <button type="button" class="btn btn-outline" data-open-modal="modal-table">+ Nueva Mesa</button>
            <button type="button" class="btn btn-outline" data-open-modal="modal-product">+ Nuevo Producto</button>
            <button type="button" class="btn btn-outline" data-open-modal="modal-promo">+ Nueva Promoción</button>
        </div>
    </div>

    {{-- KPIs generales --}}
    <div class="driver-kpis" style="grid-template-columns:repeat(4,1fr);">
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
        <div class="kpi-box">
            <div class="kpi-label">Mesas · Productos</div>
            <div class="kpi-val">{{ $tables->count() }} · {{ $categories->sum(fn($c) => $c->products->count()) }}</div>
        </div>
    </div>

    {{-- Pestanas de administracion --}}
    <div class="admin-tabs">
        <button type="button" class="admin-tab-btn active" data-admin-tab="tab-staff">👥 Personal ({{ $employees->count() }})</button>
        <button type="button" class="admin-tab-btn" data-admin-tab="tab-tables">🪑 Mesas y QR ({{ $tables->count() }})</button>
        <button type="button" class="admin-tab-btn" data-admin-tab="tab-products">🍕 Carta y Productos</button>
        <button type="button" class="admin-tab-btn" data-admin-tab="tab-promos">🏷️ Promociones y Tarjetas Regalo</button>
    </div>

    {{-- TAB 1: PERSONAL --}}
    <section id="tab-staff" class="card admin-panel-section active">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;">
            <h2 style="font-size:1.15rem;font-weight:900;">Plantilla del Establecimiento</h2>
            <button type="button" class="btn btn-primary" data-open-modal="modal-employee">+ Crear Camarero / Cocinero / Repartidor</button>
        </div>
        <table style="width:100%;border-collapse:collapse;font-size:0.92rem;">
            <thead>
                <tr style="border-bottom:2px solid #dce2ec;text-align:left;">
                    <th style="padding:0.55rem;">Nombre</th>
                    <th style="padding:0.55rem;">Correo</th>
                    <th style="padding:0.55rem;">Rol</th>
                    <th style="padding:0.55rem;">Estación / Tarifa</th>
                    <th style="padding:0.55rem;">Estado</th>
                    <th style="padding:0.55rem;text-align:right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach($employees as $emp)
                <tr style="border-bottom:1px solid #eef2f6;">
                    <td style="padding:0.6rem;"><strong>{{ $emp->full_name }}</strong></td>
                    <td style="padding:0.6rem;">{{ $emp->email }}</td>
                    <td style="padding:0.6rem;"><span class="badge badge-blue">{{ $emp->role }}</span></td>
                    <td style="padding:0.6rem;color:#5c6678;">
                        @if($emp->station)
                            {{ $emp->station->name }}
                        @elseif($emp->role === 'driver')
                            {{ number_format($emp->commission_per_km, 2, ',', '.') }} €/km
                        @else
                            Sala / General
                        @endif
                    </td>
                    <td style="padding:0.6rem;">
                        <span class="badge {{ $emp->is_active ? 'badge-green' : 'badge-red' }}">
                            {{ $emp->is_active ? 'Activo' : 'Desactivado' }}
                        </span>
                    </td>
                    <td style="padding:0.6rem;text-align:right;">
                        <button type="button" class="btn btn-outline" style="padding:0.35rem 0.7rem;font-size:0.8rem;" data-toast="Edición de empleado (prevista en Revisión 2)">Editar</button>
                        <button type="button" class="btn {{ $emp->is_active ? 'btn-danger' : 'btn-success' }}" style="padding:0.35rem 0.7rem;font-size:0.8rem;" data-toast="Cambio de estado activo/baja (previsto en Revisión 2)">
                            {{ $emp->is_active ? 'Dar baja' : 'Reactivar' }}
                        </button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    {{-- TAB 2: MESAS Y CODIGOS QR --}}
    <section id="tab-tables" class="card admin-panel-section">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;">
            <h2 style="font-size:1.15rem;font-weight:900;">Mesas y Códigos QR Generados (SimpleQrCode)</h2>
            <button type="button" class="btn btn-primary" data-open-modal="modal-table">+ Añadir Mesa</button>
        </div>
        <div class="admin-grid-3">
            @foreach($tables as $tbl)
                <div style="border:2px solid #dce2ec;border-radius:12px;padding:1rem;display:flex;justify-content:space-between;align-items:center;gap:0.8rem;">
                    <div>
                        <strong style="font-size:1.15rem;">Mesa {{ str_pad($tbl->table_number, 2, '0', STR_PAD_LEFT) }}</strong>
                        <div style="font-size:0.85rem;color:#5c6678;margin:0.2rem 0;">Capacidad: {{ $tbl->capacity }} comensales</div>
                        <span class="badge badge-green">QR: {{ $tbl->qr_token }}</span>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:0.4rem;">
                        <button type="button" class="btn btn-primary" style="padding:0.4rem 0.75rem;font-size:0.8rem;" data-toast="Descarga de cartel QR en PDF/SVG para Mesa {{ $tbl->table_number }} (Revisión 2)">Descargar QR</button>
                        <button type="button" class="btn btn-outline" style="padding:0.35rem 0.75rem;font-size:0.8rem;" data-toast="Edición de Mesa {{ $tbl->table_number }} (Revisión 2)">Editar</button>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- TAB 3: CARTA Y PRODUCTOS --}}
    <section id="tab-products" class="card admin-panel-section">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;">
            <h2 style="font-size:1.15rem;font-weight:900;">Carta, Categorías y Estaciones de Cocina</h2>
            <button type="button" class="btn btn-primary" data-open-modal="modal-product">+ Añadir Producto</button>
        </div>
        <table style="width:100%;border-collapse:collapse;font-size:0.92rem;">
            <thead>
                <tr style="border-bottom:2px solid #dce2ec;text-align:left;">
                    <th style="padding:0.55rem;">Producto</th>
                    <th style="padding:0.55rem;">Categoría</th>
                    <th style="padding:0.55rem;">Estación KDS</th>
                    <th style="padding:0.55rem;">Precio</th>
                    <th style="padding:0.55rem;text-align:right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach($categories as $cat)
                    @foreach($cat->products as $prod)
                        <tr style="border-bottom:1px solid #eef2f6;">
                            <td style="padding:0.6rem;"><strong>{{ $prod->name }}</strong></td>
                            <td style="padding:0.6rem;">{{ $cat->name }}</td>
                            <td style="padding:0.6rem;"><span class="badge badge-blue">{{ $cat->station->name }}</span></td>
                            <td style="padding:0.6rem;font-weight:800;color:#f05a1a;">{{ number_format($prod->price, 2, ',', '.') }} €</td>
                            <td style="padding:0.6rem;text-align:right;">
                                <button type="button" class="btn btn-outline" style="padding:0.35rem 0.7rem;font-size:0.8rem;" data-toast="Editar receta/ingredientes BEDCA de {{ $prod->name }} (Revisión 2)">Ingredientes</button>
                                <button type="button" class="btn btn-outline" style="padding:0.35rem 0.7rem;font-size:0.8rem;" data-toast="Editar producto {{ $prod->name }} (Revisión 2)">Editar</button>
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </section>

    {{-- TAB 4: PROMOCIONES Y TARJETAS REGALO --}}
    <section id="tab-promos" class="card admin-panel-section">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;">
            <h2 style="font-size:1.15rem;font-weight:900;">Cupones Promocionales y Tarjetas Regalo</h2>
            <button type="button" class="btn btn-primary" data-open-modal="modal-promo">+ Crear Cupón / Tarjeta Regalo</button>
        </div>
        <div class="admin-grid-3">
            @forelse($promotions as $promo)
                <div style="border:2px solid #dce2ec;border-radius:12px;padding:1rem;">
                    <span class="badge badge-orange">{{ $promo->code }}</span>
                    <div style="font-size:1.25rem;font-weight:900;margin:0.4rem 0;">
                        {{ $promo->discount_type === 'percentage' ? $promo->discount_value . ' % dto.' : number_format($promo->discount_value, 2, ',', '.') . ' € dto.' }}
                    </div>
                    <div style="font-size:0.84rem;color:#5c6678;">Pedido mínimo: {{ number_format($promo->min_order_amount, 2, ',', '.') }} €</div>
                </div>
            @empty
                <p style="color:#5c6678;">No hay promociones activas todavía.</p>
            @endforelse
        </div>
    </section>
</main>

{{-- MODAL: NUEVO EMPLEADO --}}
<div id="modal-employee" class="gh-modal-backdrop">
    <div class="gh-modal">
        <div class="gh-modal-header">
            <h3 style="font-size:1.15rem;font-weight:900;">Nuevo Empleado</h3>
            <button type="button" class="btn btn-outline" style="padding:0.25rem 0.6rem;" data-close-modal>✕</button>
        </div>
        <form data-demo-form="Empleado preparado (el alta en MySQL se conectará en Revisión 2)">
            <div class="field"><label>Nombre completo</label><input type="text" placeholder="Ej. Laura Gómez" required></div>
            <div class="field"><label>Correo electrónico</label><input type="email" placeholder="laura@laplaza.gastrohub.test" required></div>
            <div class="field">
                <label>Rol en el establecimiento</label>
                <select>
                    <option value="waiter">Camarero / Sala</option>
                    <option value="cook">Cocinero / Estación KDS</option>
                    <option value="driver">Repartidor</option>
                    <option value="admin">Administrador</option>
                </select>
            </div>
            <div class="field">
                <label>Estación de cocina (solo cocineros)</label>
                <select>
                    <option value="">— No aplica —</option>
                    @foreach($stations as $st)
                        <option value="{{ $st->id }}">{{ $st->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label>Contraseña inicial</label><input type="password" placeholder="Mínimo 6 caracteres (BCrypt)"></div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Guardar Empleado</button>
        </form>
    </div>
</div>

{{-- MODAL: NUEVA MESA --}}
<div id="modal-table" class="gh-modal-backdrop">
    <div class="gh-modal">
        <div class="gh-modal-header">
            <h3 style="font-size:1.15rem;font-weight:900;">Nueva Mesa con Código QR</h3>
            <button type="button" class="btn btn-outline" style="padding:0.25rem 0.6rem;" data-close-modal>✕</button>
        </div>
        <form data-demo-form="Mesa preparada con QR automático (guardado en BD en Revisión 2)">
            <div class="field"><label>Número de mesa</label><input type="number" value="{{ $tables->count() + 1 }}" min="1" required></div>
            <div class="field"><label>Capacidad (personas)</label><input type="number" value="4" min="1" max="20" required></div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Crear Mesa y Generar QR</button>
        </form>
    </div>
</div>

{{-- MODAL: NUEVO PRODUCTO --}}
<div id="modal-product" class="gh-modal-backdrop">
    <div class="gh-modal">
        <div class="gh-modal-header">
            <h3 style="font-size:1.15rem;font-weight:900;">Nuevo Producto de Carta</h3>
            <button type="button" class="btn btn-outline" style="padding:0.25rem 0.6rem;" data-close-modal>✕</button>
        </div>
        <form data-demo-form="Producto preparado con cálculo BEDCA (guardado en BD en Revisión 2)">
            <div class="field"><label>Nombre del plato</label><input type="text" placeholder="Ej. Pizza Cuatro Quesos" required></div>
            <div class="field">
                <label>Categoría (asigna la estación KDS)</label>
                <select>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->station->name }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label>Precio (€)</label><input type="number" step="0.10" value="11.50" required></div>
            <div class="field"><label>Descripción</label><input type="text" placeholder="Ingredientes y notas visibles en la carta QR"></div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Guardar Producto</button>
        </form>
    </div>
</div>

{{-- MODAL: NUEVA PROMOCION --}}
<div id="modal-promo" class="gh-modal-backdrop">
    <div class="gh-modal">
        <div class="gh-modal-header">
            <h3 style="font-size:1.15rem;font-weight:900;">Nueva Promoción / Cupón</h3>
            <button type="button" class="btn btn-outline" style="padding:0.25rem 0.6rem;" data-close-modal>✕</button>
        </div>
        <form data-demo-form="Cupón promocional preparado (guardado en BD en Revisión 2)">
            <div class="field"><label>Código del cupón</label><input type="text" placeholder="Ej. VERANO15" required></div>
            <div class="field"><label>Descuento (%)</label><input type="number" value="15" min="1" max="90" required></div>
            <div class="field"><label>Pedido mínimo (€)</label><input type="number" step="0.50" value="15.00" required></div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Crear Promoción</button>
        </form>
    </div>
</div>
@endsection
