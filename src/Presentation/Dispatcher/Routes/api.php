<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Presentation\Dispatcher\Controllers\ActiveOrdersController;
use Presentation\Dispatcher\Controllers\AssignOrderController;
use Presentation\Dispatcher\Controllers\DriverOrdersController;

/*
 * Dispatcher panel — public API routes.
 *
 * Loaded by Presentation\Dispatcher\Providers\DispatcherRouteServiceProvider
 * with the 'api' middleware group and the '/api' prefix already applied,
 * so paths declared here are relative to '/api'.
 */

Route::get('/orders', ActiveOrdersController::class)->name('dispatcher.orders.index');
Route::post('/orders/{id}/assign', AssignOrderController::class)
    ->whereNumber('id')
    ->name('dispatcher.orders.assign');
Route::get('/drivers/{id}/orders', DriverOrdersController::class)
    ->whereNumber('id')
    ->name('dispatcher.drivers.orders');
