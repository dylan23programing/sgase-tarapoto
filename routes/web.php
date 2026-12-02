<?php

use App\Http\Controllers\Exportaciones\ExportacionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/exportaciones/acta', [ExportacionController::class, 'acta'])->name('exportaciones.acta');
    Route::get('/exportaciones/boleta', [ExportacionController::class, 'boleta'])->name('exportaciones.boleta');
});
