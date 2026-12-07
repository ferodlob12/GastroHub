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

// Las 4 Vistas Principales + Panel de Administracion protegidos por rol
Route::get('/carta', [GastroHubController::class, 'customerMenu'])
    ->middleware('role:customer,admin,waiter')
    ->name('customer.menu');

Route::get('/sala', [GastroHubController::class, 'waiterPos'])
    ->middleware('role:waiter,admin')
    ->name('waiter.pos');

Route::get('/cocina', [GastroHubController::class, 'kitchenKds'])
    ->middleware('role:cook,admin')
    ->name('kitchen.kds');

Route::post('/cocina/linea/{lineId}', [GastroHubController::class, 'updateKdsLine'])
    ->middleware('role:cook,admin')
    ->name('kitchen.kds.update');

Route::get('/reparto', [GastroHubController::class, 'driverRoute'])
    ->middleware('role:driver,admin')
    ->name('driver.route');

Route::get('/admin', [GastroHubController::class, 'adminPanel'])
    ->middleware('role:admin')
    ->name('admin.panel');
