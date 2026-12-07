<?php
// app_web/routes/web.php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GastroHubController;
use Illuminate\Support\Facades\Route;

// Redireccion inicial al formulario de inicio de sesion
Route::get('/', fn () => redirect()->route('login'));

// Autenticacion multirol (Funcionalidad 1 - Revision 1)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Interfaz 1: Carta Digital QR publica (solo lectura, sin inicio de sesion)
Route::get('/carta/{slug?}', [GastroHubController::class, 'publicMenu'])
    ->name('public.menu');

// Interfaz 2: Pedir Online (Domicilio / Recoger, autenticada para clientes y admin)
Route::get('/pedir', [GastroHubController::class, 'customerOrder'])
    ->middleware('role:customer,admin')
    ->name('customer.order');

Route::post('/pedir', [GastroHubController::class, 'storeCustomerOrder'])
    ->middleware('role:customer,admin')
    ->name('customer.order.store');

Route::post('/pedir/{orderId}/valorar', [GastroHubController::class, 'storeReview'])
    ->middleware('role:customer,admin')
    ->name('customer.order.review');

// Vista Principal 2: Sala TPV (solo camarero y admin)
Route::get('/sala', [GastroHubController::class, 'waiterPos'])
    ->middleware('role:waiter,admin')
    ->name('waiter.pos');

Route::post('/sala/comanda', [GastroHubController::class, 'storeWaiterOrder'])
    ->middleware('role:waiter,admin')
    ->name('waiter.pos.store');

Route::post('/sala/cobrar/{orderId}', [GastroHubController::class, 'chargeTable'])
    ->middleware('role:waiter,admin')
    ->name('waiter.pos.charge');

// Vista Principal 3: Cocina KDS
Route::get('/cocina', [GastroHubController::class, 'kitchenKds'])
    ->middleware('role:cook,admin')
    ->name('kitchen.kds');

Route::post('/cocina/linea/{lineId}', [GastroHubController::class, 'updateKdsLine'])
    ->middleware('role:cook,admin')
    ->name('kitchen.kds.update');

// Vista Principal 4: Reparto
Route::get('/reparto', [GastroHubController::class, 'driverRoute'])
    ->middleware('role:driver,admin')
    ->name('driver.route');

// Panel de Administracion
Route::get('/admin', [GastroHubController::class, 'adminPanel'])
    ->middleware('role:admin')
    ->name('admin.panel');
