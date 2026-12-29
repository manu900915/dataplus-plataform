<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrdenTrabajoController;
use App\Http\Controllers\PresupuestoController;
use App\Http\Controllers\ProyectoKanbanController;
use App\Http\Controllers\SolicitudPresupuestoController;

// Landing page
Route::get('/', function () {
    return view('welcome');
});

// Redirecciones para evitar confusiones
Route::redirect('/login', '/admin/login');
Route::redirect('/dashboard', '/admin');
Route::redirect('/admin/edit-profile', '/admin/profile');

// Tus rutas personalizadas
Route::get('/proyectos/{proyecto}/presupuesto/excel', [PresupuestoController::class, 'exportarExcel'])
    ->name('proyectos.presupuesto.excel');
    
Route::get('/proyectos/{proyecto}/presupuesto/pdf', [PresupuestoController::class, 'exportarPDF'])
    ->name('proyectos.presupuesto.pdf');

Route::patch('/proyectos/{proyecto}/kanban', [ProyectoKanbanController::class, 'update'])
    ->name('proyectos.kanban.update');

// Órdenes de Trabajo (vista previa siempre disponible; PDF e impresión solo tras acuse)
Route::middleware('auth')->group(function () {
    Route::get('/ordenes-trabajo/{ordenTrabajo}/vista-previa', [OrdenTrabajoController::class, 'vistaPrevia'])
        ->name('ordenes-trabajo.preview');

    Route::get('/ordenes-trabajo/{ordenTrabajo}/pdf', [OrdenTrabajoController::class, 'exportarPdf'])
        ->name('ordenes-trabajo.pdf');

    Route::get('/ordenes-trabajo/{ordenTrabajo}/imprimir', [OrdenTrabajoController::class, 'imprimir'])
        ->name('ordenes-trabajo.imprimir');

    // Presupuesto Final de Solicitudes (exclusivo para Supervisores / Administradores)
    Route::get('/solicitudes/{solicitud}/presupuesto-final/pdf', [SolicitudPresupuestoController::class, 'exportarPdf'])
        ->name('solicitudes.presupuesto-final.pdf');
});

// Rutas de autenticación de Breeze (necesarias para el middleware)
require __DIR__.'/auth.php';