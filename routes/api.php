<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\CuentaDesembolsoPagoController;
use App\Http\Controllers\DesembolsoController;
use App\Http\Controllers\EtiquetaController;
use App\Http\Controllers\GastoController;
use App\Http\Controllers\IngresoController;
use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\IsCustomer;
use App\Http\Middleware\IsUserAuth;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);

// Private routes
Route::middleware([IsUserAuth::class])->group(function () {
    // User routes
    Route::get('/me', [AuthController::class, 'getUser']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Admin routes
    Route::middleware([IsAdmin::class])->group(function () {
        // Route::get('/products', [ProductController::class, 'getProducts']);
        // Route::get('/products/{id}', [ProductController::class, 'getProductById']);
        // Route::post('/products', [ProductController::class, 'addProduct']);
        // Route::patch('/products/{id}', [ProductController::class, 'updateProductById']);
        // Route::delete('/products/{id}', [ProductController::class, 'deleteProductById']);
    });

    // Customer routes
    Route::middleware([IsCustomer::class])->group(function () {

        // Etiquetas
        Route::post('/etiquetas', [EtiquetaController::class, 'create']);
        Route::put('/etiquetas/{id}', [EtiquetaController::class, 'update']);
        Route::delete('/etiquetas/{id}', [EtiquetaController::class, 'delete']);
        Route::get('/etiquetas', [EtiquetaController::class, 'getAll']);

        // Cuentas
        Route::post('/cuentas', [CuentaController::class, 'create']);
        Route::put('/cuentas/{id}', [CuentaController::class, 'update']);
        Route::get('/cuentas', [CuentaController::class, 'getAll']);
        Route::put('/cuentas/change-state/{id}', [CuentaController::class, 'changeState']);

        // Ingresos
        Route::post('/ingresos', [IngresoController::class, 'create']);
        Route::post('/ingresos/{id}', [IngresoController::class, 'update']);
        Route::get('/ingresos', [IngresoController::class, 'getAll']);

        // Gastos
        Route::post('/gastos', [GastoController::class, 'create']);
        Route::post('/gastos/{id}', [GastoController::class, 'update']);
        Route::get('/gastos', [GastoController::class, 'getAll']);

        // Desembolsos
        Route::post('/desembolsos', [DesembolsoController::class, 'create']);
        Route::post('/desembolsos/pagos', [CuentaDesembolsoPagoController::class, 'create']); // Pagos
        Route::post('/desembolsos/{id}', [DesembolsoController::class, 'update']);
        Route::put('/desembolsos/{id}/change-state', [DesembolsoController::class, 'changeState']);
        Route::get('/desembolsos', [DesembolsoController::class, 'getAll']);
        Route::get('/desembolsos/{id}', [DesembolsoController::class, 'getById']);

        // Pagos Desembolsos
        Route::post('/desembolsos/pagos/{id}', [CuentaDesembolsoPagoController::class, 'update']); // Pagos
        Route::delete('/desembolsos/pagos/{id}', [CuentaDesembolsoPagoController::class, 'delete']); // Pagos')

    });
});