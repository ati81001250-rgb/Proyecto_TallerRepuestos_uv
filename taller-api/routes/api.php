<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\EquipoController;
use App\Http\Controllers\Api\ReparacionController;
use App\Http\Controllers\Api\RepuestosController;
use App\Http\Controllers\Api\TecnicoController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // =========================================================================
    // 1. ZONA PÚBLICA: Puerta de entrada (No exige Token Bearer)
    // =========================================================================
    Route::post('/auth/register', [AuthController::class, 'register']);

    /*
     * POST: Obliga a que correo y clave viajen ocultos en el Body JSON
     * (nunca en la URL)
     */
    Route::post('/auth/login', [AuthController::class, 'login']);

    // =========================================================================
    // 2. ZONA PROTEGIDA: Filtrada por middleware('auth:api')
    // =========================================================================
    Route::middleware('auth:api')->group(function (): void {
        // Gestión de sesión del técnico autenticado
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Rutas protegidas de Repuestos
        Route::get('/repuestos', [RepuestosController::class, 'index']);
        Route::get('/repuestos/{id}', [RepuestosController::class, 'show']);
        Route::post('/repuestos', [RepuestosController::class, 'store']);
        Route::match(['put', 'patch'], '/repuestos/{id}', [RepuestosController::class, 'update']);
        Route::delete('/repuestos/{id}', [RepuestosController::class, 'destroy']);

        // Rutas protegidas de Clientes
        Route::get('/clientes', [ClienteController::class, 'index']);
        Route::get('/clientes/{id}', [ClienteController::class, 'show']);
        Route::post('/clientes', [ClienteController::class, 'store']);
        Route::match(['put', 'patch'], '/clientes/{id}', [ClienteController::class, 'update']);
        Route::delete('/clientes/{id}', [ClienteController::class, 'destroy']);

        // Rutas protegidas de Equipos
        Route::get('/equipos', [EquipoController::class, 'index']);
        Route::get('/equipos/{id}', [EquipoController::class, 'show']);
        Route::post('/equipos', [EquipoController::class, 'store']);
        Route::match(['put', 'patch'], '/equipos/{id}', [EquipoController::class, 'update']);
        Route::delete('/equipos/{id}', [EquipoController::class, 'destroy']);

        // Rutas protegidas de Técnicos
        Route::get('/tecnicos', [TecnicoController::class, 'index']);
        Route::get('/tecnicos/{id}', [TecnicoController::class, 'show']);
        Route::post('/tecnicos', [TecnicoController::class, 'store']);
        Route::match(['put', 'patch'], '/tecnicos/{id}', [TecnicoController::class, 'update']);
        Route::delete('/tecnicos/{id}', [TecnicoController::class, 'destroy']);

        // Rutas protegidas de Reparaciones
        Route::get('/reparaciones', [ReparacionController::class, 'index']);
        Route::get('/reparaciones/{id}', [ReparacionController::class, 'show']);
        Route::post('/reparaciones', [ReparacionController::class, 'store']);
        Route::match(['put', 'patch'], '/reparaciones/{id}', [ReparacionController::class, 'update']);
        Route::delete('/reparaciones/{id}', [ReparacionController::class, 'destroy']);
    });
});