<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\ClienteApiController;
use App\Http\Controllers\Api\IncidenciaApiController;
use App\Http\Controllers\Api\OrdenTrabajoApiController;
use Illuminate\Support\Facades\Route;

// ─── Autenticación pública (rate-limited contra fuerza bruta) ───
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthApiController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('api.auth.login');
});

// ─── Rutas protegidas por token Bearer (LDAP/local vía hybrid provider) ───
Route::middleware('api.auth')->group(function () {
    // Sesión actual
    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthApiController::class, 'me'])->name('api.auth.me');
        Route::post('/logout', [AuthApiController::class, 'logout'])->name('api.auth.logout');
        Route::post('/logout-all', [AuthApiController::class, 'logoutAll'])->name('api.auth.logout-all');
    });

    // Catálogos y creación rápida de clientes
    Route::get('/clientes', [ClienteApiController::class, 'index'])->name('api.clientes.index');
    Route::post('/clientes', [ClienteApiController::class, 'store'])->name('api.clientes.store');
    Route::get('/usuarios-operativos', [ClienteApiController::class, 'usuariosOperativos'])->name('api.usuarios.operativos');

    // Incidencias y tablero Kanban
    Route::get('/incidencias/meta', [IncidenciaApiController::class, 'meta'])->name('api.incidencias.meta');
    Route::get('/incidencias', [IncidenciaApiController::class, 'index'])->name('api.incidencias.index');
    Route::post('/incidencias', [IncidenciaApiController::class, 'store'])->name('api.incidencias.store');
    Route::get('/incidencias/{incidencia}', [IncidenciaApiController::class, 'show'])->name('api.incidencias.show');
    Route::patch('/incidencias/{incidencia}', [IncidenciaApiController::class, 'update'])->name('api.incidencias.update');
    Route::patch('/incidencias/{incidencia}/estado', [IncidenciaApiController::class, 'cambiarEstado'])->name('api.incidencias.estado');
    Route::post('/incidencias/{incidencia}/pedir-asignacion', [IncidenciaApiController::class, 'pedirAsignacion'])->name('api.incidencias.pedir-asignacion');
    Route::post('/incidencias/{incidencia}/tomar', [IncidenciaApiController::class, 'tomar'])->name('api.incidencias.tomar');

    // Órdenes de Trabajo (OT)
    Route::post('/incidencias/{incidencia}/ordenes-trabajo', [OrdenTrabajoApiController::class, 'store'])->name('api.ot.store');
    Route::get('/ordenes-trabajo/{ordenTrabajo}', [OrdenTrabajoApiController::class, 'show'])->name('api.ot.show');
    Route::post('/ordenes-trabajo/{ordenTrabajo}/acusar', [OrdenTrabajoApiController::class, 'acusar'])->name('api.ot.acusar');
    Route::get('/ordenes-trabajo/{ordenTrabajo}/vista-previa', [OrdenTrabajoApiController::class, 'vistaPrevia'])->name('api.ot.preview');
    Route::get('/ordenes-trabajo/{ordenTrabajo}/pdf', [OrdenTrabajoApiController::class, 'exportarPdf'])->name('api.ot.pdf');
    Route::get('/ordenes-trabajo/{ordenTrabajo}/imprimir', [OrdenTrabajoApiController::class, 'imprimir'])->name('api.ot.imprimir');
});
