<?php

use App\Http\Controllers\Gestion\ActividadFotoController;
use App\Http\Controllers\Gestion\CotizacionAdjuntoController;
use App\Http\Controllers\Gestion\CotizacionPdfController;
use App\Http\Controllers\Gestion\FacturaVentaArchivoController;
use App\Http\Controllers\Gestion\GastoComprobanteController;
use App\Http\Controllers\Gestion\InformeController;
use App\Http\Controllers\Gestion\PropuestaPdfController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::prefix('gestion')->group(function () {
    require __DIR__.'/auth.php';

    Volt::route('', 'gestion.dashboard')
        ->middleware('auth')
        ->name('dashboard');

    Route::view('perfil', 'profile')
        ->middleware('auth')
        ->name('profile');

    Route::middleware('auth')->name('gestion.')->group(function () {
        Volt::route('clientes', 'gestion.clientes.index')->name('clientes.index');
        Volt::route('clientes/crear', 'gestion.clientes.form')->name('clientes.create');
        Volt::route('clientes/{cliente}/editar', 'gestion.clientes.form')->name('clientes.edit');

        Volt::route('cotizaciones', 'gestion.cotizaciones.index')->name('cotizaciones.index');
        Volt::route('cotizaciones/crear', 'gestion.cotizaciones.form')->name('cotizaciones.create');
        Volt::route('cotizaciones/{cotizacion}/editar', 'gestion.cotizaciones.form')->name('cotizaciones.edit');
        Route::get('cotizaciones/{cotizacion}/pdf', CotizacionPdfController::class)->name('cotizaciones.pdf');
        Route::get('cotizaciones/{cotizacion}/adjunto', CotizacionAdjuntoController::class)->name('cotizaciones.adjunto');
        Volt::route('cotizaciones/{cotizacion}', 'gestion.cotizaciones.show')->name('cotizaciones.show');

        Volt::route('propuestas', 'gestion.propuestas.index')->name('propuestas.index');
        Volt::route('propuestas/crear', 'gestion.propuestas.form')->name('propuestas.create');
        Volt::route('propuestas/{propuesta}/editar', 'gestion.propuestas.form')->name('propuestas.edit');
        Route::get('propuestas/{propuesta}/pdf', PropuestaPdfController::class)->name('propuestas.pdf');
        Volt::route('propuestas/{propuesta}', 'gestion.propuestas.show')->name('propuestas.show');

        Route::get('gastos/{gasto}/comprobante', GastoComprobanteController::class)->name('gastos.comprobante');

        Route::get('facturas-venta/{facturaVenta}/archivo', FacturaVentaArchivoController::class)->name('facturas-venta.archivo');

        Route::get('actividad-fotos/{foto}', ActividadFotoController::class)->name('actividad-fotos.ver');

        Volt::route('proyectos', 'gestion.proyectos.index')->name('proyectos.index');
        Volt::route('proyectos/crear', 'gestion.proyectos.form')->name('proyectos.create');
        Volt::route('proyectos/{proyecto}/editar', 'gestion.proyectos.form')->name('proyectos.edit');
        Volt::route('proyectos/{proyecto}', 'gestion.proyectos.show')->name('proyectos.show');

        Volt::route('contabilidad', 'gestion.contabilidad.index')->name('contabilidad.index');
        Volt::route('conciliacion', 'gestion.conciliacion.index')->name('conciliacion.index');

        Volt::route('informes', 'gestion.informes.index')->name('informes.index');
        Route::get('informes/{reporte}/{formato}', InformeController::class)->name('informes.export');

        Volt::route('compra-agil', 'gestion.compra-agil.index')->name('compra-agil.index');
    });
});
