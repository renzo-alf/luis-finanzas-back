<?php

use App\Http\Controllers\AhorroController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompromisoController;
use App\Http\Controllers\CreditoController;
use App\Http\Controllers\CreditoPagoController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\CuentaDesembolsoPagoController;
use App\Http\Controllers\CumplidoController;
use App\Http\Controllers\DesembolsoController;
use App\Http\Controllers\EtiquetaController;
use App\Http\Controllers\GastoController;
use App\Http\Controllers\IngresoController;
use App\Http\Controllers\PPPagoController;
use App\Http\Controllers\PrestamoPersonalController;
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

        // Pagos del Desembolsos
        Route::post('/desembolsos/pagos/{id}', [CuentaDesembolsoPagoController::class, 'update']); // Pagos
        Route::delete('/desembolsos/pagos/{id}', [CuentaDesembolsoPagoController::class, 'delete']); // Pagos')

        // Compromisos
        Route::post('/compromisos', [CompromisoController::class, 'create']);
        Route::post('/compromisos/cumplidos', [CumplidoController::class, 'create']); // Cumplidos
        Route::post('/compromisos/{id}', [CompromisoController::class, 'update']);
        Route::put('/compromisos/{id}/change-state', [CompromisoController::class, 'changeState']);
        Route::get('/compromisos', [CompromisoController::class, 'getAll']);
        Route::get('/compromisos/{id}', [CompromisoController::class, 'getById']);

        // Cumplidos del compromiso
        Route::post('/compromisos/cumplidos/{id}', [CumplidoController::class, 'update']); // Cumplidos
        Route::delete('/compromisos/cumplidos/{id}', [CumplidoController::class, 'delete']); // Cumplidos')

        // Ahorros
        Route::post('/ahorros', [AhorroController::class, 'create']);
        Route::put('/ahorros/{id}', [AhorroController::class, 'update']);
        Route::put('/ahorros/{id}/change-state', [AhorroController::class, 'changeState']);
        Route::get('/ahorros', [AhorroController::class, 'getAll']);
        Route::get('/ahorros/{id}', [AhorroController::class, 'getById']);

        // Prestamos personales
        Route::post('/prestamos-personales', [PrestamoPersonalController::class, 'create']);
        Route::post('/prestamos-personales/pagos', [PPPagoController::class, 'create']); // Pagos
        Route::post('/prestamos-personales/{id}', [PrestamoPersonalController::class, 'update']);
        // Route::put('/ahorros/{id}/change-state', [AhorroController::class, 'changeState']);
        Route::get('/prestamos-personales', [PrestamoPersonalController::class, 'getAll']);
        Route::get('/prestamos-personales/{id}', [PrestamoPersonalController::class, 'getById']);

        // Pagos del Prestamo Personal
        Route::post('/prestamos-personales/pagos/{id}', [PPPagoController::class, 'update']); // Pagos
        Route::delete('/prestamos-personales/pagos/{id}', [PPPagoController::class, 'delete']); // Pagos

        // Creditos
        Route::post('/creditos', [CreditoController::class, 'create']);
        Route::put('/creditos/{id}', [CreditoController::class, 'update']);
        // Route::put('/ahorros/{id}/change-state', [AhorroController::class, 'changeState']);
        Route::get('/creditos', [CreditoController::class, 'getAll']);
        Route::get('/creditos/{id}', [CreditoController::class, 'getById']);

        // Pagos del credito
        Route::post('/creditos/pagos', [CreditoPagoController::class, 'create']); // Pagos
        Route::post('/creditos/pagos/{id}', [CreditoPagoController::class, 'update']); // Pagos
        Route::delete('/creditos/pagos/{id}', [CreditoPagoController::class, 'delete']); // Pagos
    });
});