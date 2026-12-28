<?php

use App\Http\Controllers\TiendaController;
use App\Models\Producto;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home', [
        'productos' => Producto::query()->publicado()->ordenTienda()->limit(3)->get(),
    ]);
})->name('home');

Route::prefix('tienda')->name('tienda.')->controller(TiendaController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{producto:slug}', 'show')->name('show');
    Route::get('{producto:slug}/pedir', 'pedir')->name('pedir');
    Route::get('{producto:slug}/foto', 'foto')->name('foto');
});
