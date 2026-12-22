<?php

use App\Http\Controllers\Api\OfertaIaController;
use App\Http\Middleware\VerificarTokenOfertasIa;
use Illuminate\Support\Facades\Route;

Route::middleware([VerificarTokenOfertasIa::class, 'throttle:30,1'])->group(function () {
    Route::post('ofertas-ia', [OfertaIaController::class, 'store'])->name('api.ofertas-ia.store');
});
