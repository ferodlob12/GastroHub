<?php
// app_web/app/Http/Controllers/GastroHubController.php

namespace App\Http\Controllers;

use App\Models\Allergen;
use App\Models\Business;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\DeliveryRoute;
use App\Models\DiningTable;
use App\Models\Employee;
use App\Models\GiftCard;
use App\Models\OrderLine;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GastroHubController extends Controller
{
    // Carga el catalogo de categorias, platos, kcal BEDCA y alergenos de un negocio
    private function loadMenuCatalog(int $businessId): array
    {
        $allergens = Allergen::orderBy('id')->get();

        $categories = Category::with([
            'station',
            'products' => fn ($q) => $q->where('is_available', true)->orderBy('id'),
            'products.ingredients.allergens',
        ])
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get();

        // Calcula en PHP las kilocalorias BEDCA y la lista unica de alergenos de cada producto
        foreach ($categories as $category) {
            foreach ($category->products as $product) {
                $kcal = 0;
                $prodAllergens = [];
                foreach ($product->ingredients as $ing) {
                    $kcal += ($ing->pivot->quantity_grams * $ing->kcal_per_100g) / 100;
                    foreach ($ing->allergens as $alg) {
                        $prodAllergens[$alg->code] = $alg;
                    }
                }
                $product->computed_kcal = (int) round($kcal);
                $product->computed_allergens = array_values($prodAllergens);
                $product->allergen_codes = implode(',', array_keys($prodAllergens));
            }
        }

        return [$allergens, $categories];
    }

    // Interfaz 1: Carta Digital QR publica (solo lectura, sin inicio de sesion)
    public function publicMenu(?string $slug = null): View
    {
        $user = session('gh_user');

        if ($slug !== null && $slug !== '') {
            $business = Business::where('slug', $slug)
                ->where('is_active', true)
                ->firstOrFail();
        } elseif ($user && !empty($user['business_id'])) {
            $business = Business::where('id', $user['business_id'])
                ->where('is_active', true)
                ->firstOrFail();
        } else {
            $business = Business::where('is_active', true)
                ->orderBy('id')
                ->firstOrFail();
        }

        [$allergens, $categories] = $this->loadMenuCatalog($business->id);

        return view('public_menu', compact('user', 'business', 'allergens', 'categories'));
    }

    // Interfaz 2: Pedir Online (Domicilio / Recoger, autenticada para clientes y admin)
    public function customerOrder(): View
    {
        $user = session('gh_user');
        $business = Business::findOrFail($user['business_id']);
        [$allergens, $categories] = $this->loadMenuCatalog($business->id);

        $customer = $user['role'] === 'customer'
            ? Customer::find($user['id'])
            : null;

        $promotions = Promotion::where('business_id', $business->id)
            ->where('is_active', true)
            ->get(['id', 'name', 'coupon_code', 'discount_type', 'discount_value']);

        // Solo muestra seguimiento si el cliente tiene un pedido real activo o recien entregado sin valorar
        $activeOrder = null;
        if ($user['role'] === 'customer') {
            $activeOrder = CustomerOrder::with(['lines.product', 'review'])
                ->where('business_id', $business->id)
                ->where('customer_id', $user['id'])
                ->whereIn('delivery_type', ['delivery', 'takeaway'])
                ->whereNotIn('status', ['delivered', 'cancelled'])
                ->orderByDesc('id')
                ->first();

            if (!$activeOrder) {
                $activeOrder = CustomerOrder::with(['lines.product', 'review'])
                    ->where('business_id', $business->id)
                    ->where('customer_id', $user['id'])
                    ->whereIn('delivery_type', ['delivery', 'takeaway'])
                    ->where('status', 'delivered')
                    ->doesntHave('review')
                    ->orderByDesc('id')
                    ->first();
            }
        }

        return view('customer_menu', compact(
            'user',
            'business',
            'allergens',
            'categories',
            'customer',
            'activeOrder',
            'promotions'
        ));
    }

    // Crea un pedido online (domicilio o recoger) que entra directamente a cocina sin pasar por sala
    public function storeCustomerOrder(Request $request): JsonResponse
    {
        $user = session('gh_user');
        $businessId = (int) $user['business_id'];

        $data = $request->validate([
            'delivery_type' => ['required', 'in:delivery,takeaway'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['required', 'in:stripe_online,gift_card'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'gift_card_code' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        if ($data['delivery_type'] === 'delivery' && trim((string) ($data['delivery_address'] ?? '')) === '') {
            return response()->json(['error' => 'Indica una dirección de entrega para pedidos a domicilio.'], 422);
        }

        $productIds = collect($data['items'])->pluck('product_id')->unique()->all();
        $products = Product::whereIn('id', $productIds)
            ->where('is_available', true)
            ->whereHas('category', fn ($q) => $q->where('business_id', $businessId))
            ->get()
            ->keyBy('id');

        if ($products->count() !== count($productIds)) {
            return response()->json(['error' => 'Alguno de los productos seleccionados no está disponible.'], 422);
        }

        $giftCard = null;
        if ($data['payment_method'] === 'gift_card') {
            $gcCode = strtoupper(trim((string) ($data['gift_card_code'] ?? '')));
            if ($gcCode === '') {
                return response()->json(['error' => 'Introduce un código de tarjeta regalo válido.'], 422);
            }
            $giftCard = GiftCard::where('business_id', $businessId)
                ->where('code', $gcCode)
                ->where('is_active', true)
                ->first();

            if (!$giftCard) {
                return response()->json(['error' => 'La tarjeta regalo indicada no existe o no está activa.'], 422);
            }
        }

        $subtotal = 0.0;
        foreach ($data['items'] as $item) {
            $prod = $products[$item['product_id']];
            $subtotal += ((float) $prod->price) * ((int) $item['quantity']);
        }
        $subtotal = round($subtotal, 2);

        $promotion = null;
        $discountAmount = 0.0;
        $couponCode = strtoupper(trim((string) ($data['coupon_code'] ?? '')));
        if ($couponCode !== '') {
            $promotion = Promotion::where('business_id', $businessId)
                ->where('coupon_code', $couponCode)
                ->where('is_active', true)
                ->first();

            if ($promotion) {
                $discountAmount = $promotion->discount_type === 'percentage'
                    ? round($subtotal * ((float) $promotion->discount_value / 100), 2)
                    : min($subtotal, round((float) $promotion->discount_value, 2));
            }
        }

        $totalAmount = max(0.0, round($subtotal - $discountAmount, 2));

        if ($giftCard && (float) $giftCard->current_balance < $totalAmount) {
            return response()->json(['error' => 'Saldo insuficiente en la tarjeta regalo.'], 422);
        }

        $order = DB::transaction(function () use (
            $businessId,
            $user,
            $data,
            $products,
            $promotion,
            $giftCard,
            $subtotal,
            $discountAmount,
            $totalAmount
        ) {
            $order = CustomerOrder::create([
                'business_id' => $businessId,
                'customer_id' => $user['role'] === 'customer' ? $user['id'] : null,
                'employee_id' => null,
                'dining_table_id' => null,
                'promotion_id' => $promotion?->id,
                'source_channel' => 'web',
                'delivery_type' => $data['delivery_type'],
                'status' => 'accepted',
                'delivery_address' => $data['delivery_type'] === 'delivery'
                    ? trim((string) $data['delivery_address'])
                    : null,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                    ? trim((string) $data['notes'])
                    : null,
            ]);

            foreach ($data['items'] as $item) {
                $prod = $products[$item['product_id']];
                OrderLine::create([
                    'order_id' => $order->id,
                    'product_id' => $prod->id,
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => $prod->price,
                    'prep_status' => 'queued',
                    'notes' => null,
                ]);
            }

            if ($totalAmount > 0) {
                Payment::create([
                    'order_id' => $order->id,
                    'gift_card_id' => $giftCard?->id,
                    'payment_method' => $data['payment_method'],
                    'amount' => $totalAmount,
                    'payment_status' => 'confirmed',
                    'external_reference' => $data['payment_method'] === 'stripe_online'
                        ? 'pi_test_' . $order->id . '_' . time()
                        : $giftCard?->code,
                    'paid_at' => now(),
                ]);

                if ($giftCard) {
                    $giftCard->current_balance = max(0, round((float) $giftCard->current_balance - $totalAmount, 2));
                    $giftCard->save();
                }
            }

            if ($promotion) {
                $promotion->increment('current_uses');
            }

            return $order;
        });

        return response()->json(['ok' => true, 'order_id' => $order->id]);
    }

    // Guarda la valoracion de un pedido entregado del cliente
    public function storeReview(Request $request, int $orderId): JsonResponse
    {
        $user = session('gh_user');
        $businessId = (int) $user['business_id'];

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $orderQuery = CustomerOrder::with('review')
            ->where('id', $orderId)
            ->where('business_id', $businessId);

        if ($user['role'] === 'customer') {
            $orderQuery->where('customer_id', $user['id']);
        }

        $order = $orderQuery->firstOrFail();

        if ($order->status !== 'delivered') {
            return response()->json(['error' => 'Solo puedes valorar pedidos ya entregados.'], 422);
        }

        if ($order->review) {
            return response()->json(['error' => 'Este pedido ya ha sido valorado.'], 422);
        }

        Review::create([
            'order_id' => $order->id,
            'rating' => (int) $data['rating'],
            'comment' => isset($data['comment']) && trim((string) $data['comment']) !== ''
                ? trim((string) $data['comment'])
                : null,
        ]);

        return response()->json(['ok' => true]);
    }

    // Vista Principal 2: Panel TPV Tactil de Sala para Camareros (solo pedidos de sala dine_in)
    public function waiterPos(): View
    {
        $user = session('gh_user');
        $businessId = (int) $user['business_id'];

        $tables = DiningTable::where('business_id', $businessId)
            ->where('is_active', true)
            ->orderBy('table_number')
            ->get();

        $orders = CustomerOrder::with(['lines.product', 'diningTable'])
            ->where('business_id', $businessId)
            ->where('delivery_type', 'dine_in')
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->orderByDesc('id')
            ->get();

        $categories = Category::with([
            'products' => fn ($q) => $q->where('is_available', true)->orderBy('id'),
        ])
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get();

        $tableOrdersMap = [];
        foreach ($tables as $tbl) {
            $ord = $orders->first(fn ($o) => (int) $o->dining_table_id === (int) $tbl->id);
            $tableOrdersMap[$tbl->id] = $ord ? [
                'order_id' => $ord->id,
                'table_number' => $tbl->table_number,
                'total_amount' => (float) $ord->total_amount,
                'notes' => $ord->notes,
                'lines' => $ord->lines->map(fn ($l) => [
                    'id' => $l->id,
                    'product_name' => $l->product ? $l->product->name : 'Producto',
                    'quantity' => (int) $l->quantity,
                    'unit_price' => (float) $l->unit_price,
                    'line_total' => round((float) $l->unit_price * (int) $l->quantity, 2),
                    'prep_status' => $l->prep_status,
                    'notes' => $l->notes,
                ])->values()->all(),
            ] : null;
        }

        return view('waiter_pos', compact('user', 'tables', 'orders', 'categories', 'tableOrdersMap'));
    }

    // Crea una nueva comanda de sala o anade una ronda a una mesa ya ocupada
    public function storeWaiterOrder(Request $request): JsonResponse
    {
        $user = session('gh_user');
        $businessId = (int) $user['business_id'];

        $data = $request->validate([
            'dining_table_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $table = DiningTable::where('id', $data['dining_table_id'])
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->firstOrFail();

        $productIds = collect($data['items'])->pluck('product_id')->unique()->all();
        $products = Product::whereIn('id', $productIds)
            ->where('is_available', true)
            ->whereHas('category', fn ($q) => $q->where('business_id', $businessId))
            ->get()
            ->keyBy('id');

        if ($products->count() !== count($productIds)) {
            return response()->json(['error' => 'Alguno de los productos seleccionados no está disponible.'], 422);
        }

        $roundSubtotal = 0.0;
        foreach ($data['items'] as $item) {
            $prod = $products[$item['product_id']];
            $roundSubtotal += ((float) $prod->price) * ((int) $item['quantity']);
        }
        $roundSubtotal = round($roundSubtotal, 2);
        $note = trim((string) ($data['notes'] ?? ''));

        $result = DB::transaction(function () use ($businessId, $user, $table, $data, $products, $roundSubtotal, $note) {
            $order = CustomerOrder::where('business_id', $businessId)
                ->where('dining_table_id', $table->id)
                ->where('delivery_type', 'dine_in')
                ->whereNotIn('status', ['delivered', 'cancelled'])
                ->orderByDesc('id')
                ->first();

            $isRound = $order !== null;

            if ($isRound) {
                $order->subtotal = round((float) $order->subtotal + $roundSubtotal, 2);
                $order->total_amount = max(0.0, round($order->subtotal - (float) $order->discount_amount, 2));
                if ($note !== '') {
                    $combinedNotes = $order->notes ? ($order->notes . ' | ' . $note) : $note;
                    $order->notes = mb_substr($combinedNotes, 0, 500);
                }
                if (in_array($order->status, ['pending', 'accepted', 'ready'], true)) {
                    $order->status = 'preparing';
                }
                $order->save();
            } else {
                $order = CustomerOrder::create([
                    'business_id' => $businessId,
                    'customer_id' => null,
                    'employee_id' => $user['id'],
                    'dining_table_id' => $table->id,
                    'promotion_id' => null,
                    'source_channel' => 'waiter',
                    'delivery_type' => 'dine_in',
                    'status' => 'preparing',
                    'subtotal' => $roundSubtotal,
                    'discount_amount' => 0.00,
                    'total_amount' => $roundSubtotal,
                    'notes' => $note !== '' ? $note : null,
                ]);
            }

            foreach ($data['items'] as $item) {
                $prod = $products[$item['product_id']];
                OrderLine::create([
                    'order_id' => $order->id,
                    'product_id' => $prod->id,
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => $prod->price,
                    'prep_status' => 'queued',
                    'notes' => $note !== '' ? mb_substr($note, 0, 255) : null,
                ]);
            }

            return ['order' => $order, 'is_round' => $isRound];
        });

        return response()->json([
            'ok' => true,
            'order_id' => $result['order']->id,
            'is_round' => $result['is_round'],
            'total_amount' => (float) $result['order']->total_amount,
        ]);
    }

    // Cobra una mesa ocupada, registra el pago y cierra el pedido (delivered) liberando la mesa
    public function chargeTable(Request $request, int $orderId): JsonResponse
    {
        $user = session('gh_user');
        $businessId = (int) $user['business_id'];

        $data = $request->validate([
            'payment_method' => ['required', 'in:cash,card_pos,gift_card'],
        ]);

        $order = CustomerOrder::where('id', $orderId)
            ->where('business_id', $businessId)
            ->where('delivery_type', 'dine_in')
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->firstOrFail();

        DB::transaction(function () use ($order, $data) {
            if ((float) $order->total_amount > 0) {
                Payment::create([
                    'order_id' => $order->id,
                    'gift_card_id' => null,
                    'payment_method' => $data['payment_method'],
                    'amount' => $order->total_amount,
                    'payment_status' => 'confirmed',
                    'external_reference' => 'tpv_' . $order->id . '_' . time(),
                    'paid_at' => now(),
                ]);
            }

            $order->status = 'delivered';
            $order->save();
        });

        return response()->json(['ok' => true, 'order_id' => $order->id]);
    }

    // Vista Principal 3: Pantalla de Cocina por Estaciones (KDS)
    public function kitchenKds(Request $request): View
    {
        $user = session('gh_user');
        $businessId = $user['business_id'];
        $stations = Station::where('business_id', $businessId)->orderBy('id')->get();
        $activeStationId = $request->integer('station_id') ?: ($user['station_id'] ?: 1);

        $lines = OrderLine::with(['product.category.station', 'order.diningTable'])
            ->whereHas('order', function ($q) use ($businessId) {
                $q->where('business_id', $businessId)
                    ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready']);
            })
            ->whereHas('product.category', function ($q) use ($activeStationId) {
                $q->where('station_id', $activeStationId);
            })
            ->orderBy('id')
            ->get();

        return view('kitchen_kds', compact('user', 'stations', 'activeStationId', 'lines'));
    }

    // Actualizacion rapida desde el KDS mediante fetch() de JavaScript nativo
    public function updateKdsLine(Request $request, int $lineId): JsonResponse
    {
        $nextStatus = $request->input('prep_status');
        if (!in_array($nextStatus, ['preparing', 'ready'], true)) {
            return response()->json(['error' => 'Estado no válido.'], 422);
        }

        $line = OrderLine::findOrFail($lineId);
        $line->prep_status = $nextStatus;
        $line->save();

        return response()->json(['ok' => true, 'prep_status' => $line->prep_status]);
    }

    // Vista Principal 4: Panel de Ruta Optimizada para Repartidores
    public function driverRoute(): View
    {
        $user = session('gh_user');
        $business = Business::findOrFail($user['business_id']);

        $route = DeliveryRoute::with(['stops.order.customer'])
            ->where('driver_employee_id', $user['id'])
            ->orderByDesc('id')
            ->first();

        if (!$route) {
            $route = DeliveryRoute::with(['stops.order.customer'])->orderByDesc('id')->first();
        }

        return view('driver_route', compact('user', 'business', 'route'));
    }

    // Panel de Administracion del negocio
    public function adminPanel(): View
    {
        $user = session('gh_user');
        $businessId = $user['business_id'];

        $employees = Employee::with('station')->where('business_id', $businessId)->get();
        $tables = DiningTable::where('business_id', $businessId)->orderBy('table_number')->get();
        $stations = Station::where('business_id', $businessId)->orderBy('id')->get();
        $categories = Category::with(['station', 'products'])->where('business_id', $businessId)->orderBy('display_order')->get();
        $promotions = \App\Models\Promotion::where('business_id', $businessId)->get();
        $ordersCount = CustomerOrder::where('business_id', $businessId)->count();
        $revenueTotal = (float) CustomerOrder::where('business_id', $businessId)->sum('total_amount');

        return view('admin_panel', compact(
            'user',
            'employees',
            'tables',
            'stations',
            'categories',
            'promotions',
            'ordersCount',
            'revenueTotal'
        ));
    }
}
