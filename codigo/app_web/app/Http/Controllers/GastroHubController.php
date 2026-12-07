<?php
// app_web/app/Http/Controllers/GastroHubController.php

namespace App\Http\Controllers;

use App\Models\Allergen;
use App\Models\Business;
use App\Models\Category;
use App\Models\CustomerOrder;
use App\Models\DeliveryRoute;
use App\Models\DiningTable;
use App\Models\Employee;
use App\Models\OrderLine;
use App\Models\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GastroHubController extends Controller
{
    // Vista Principal 1: Carta Digital del Cliente (kcal BEDCA + filtro 14 alergenos)
    public function customerMenu(): View
    {
        $user = session('gh_user');
        $business = Business::findOrFail($user['business_id']);
        $allergens = Allergen::orderBy('id')->get();

        $categories = Category::with(['station', 'products.ingredients.allergens'])
            ->where('business_id', $business->id)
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

        return view('customer_menu', compact('user', 'business', 'allergens', 'categories'));
    }

    // Vista Principal 2: Panel TPV Tactil de Sala para Camareros
    public function waiterPos(): View
    {
        $user = session('gh_user');
        $businessId = $user['business_id'];

        $tables = DiningTable::where('business_id', $businessId)->orderBy('table_number')->get();
        $orders = CustomerOrder::with(['lines.product', 'diningTable', 'customer'])
            ->where('business_id', $businessId)
            ->orderByDesc('id')
            ->get();

        $categories = Category::with('products')
            ->where('business_id', $businessId)
            ->orderBy('display_order')
            ->get();

        return view('waiter_pos', compact('user', 'tables', 'orders', 'categories'));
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
