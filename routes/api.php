<?php

use App\Http\Controllers\{AnimalController, AuthController, RecursoController};
use Illuminate\Support\Facades\Route;

Route::post('auth/login', [AuthController::class, 'login']);

// Públicas
Route::get('recursos', [RecursoController::class, 'index']);
Route::get('recursos/{recurso}', [RecursoController::class, 'show']);
Route::get('animales', [AnimalController::class, 'index']);
Route::post('animales', [AnimalController::class, 'store']);
Route::patch('animales/{animal}/alimentacion', [AnimalController::class, 'alimentacion']);

// Rol ENCARGADO_PESEBRE (auth primero → 401, luego rol → 403)
Route::middleware(['auth:sanctum', 'rol:ENCARGADO_PESEBRE'])->group(function () {
    Route::post('recursos', [RecursoController::class, 'store']);
    Route::patch('recursos/{recurso}/consumo', [RecursoController::class, 'consumo']);
    Route::patch('recursos/{recurso}/reabastecimiento', [RecursoController::class, 'reabastecimiento']);
    Route::delete('recursos/{recurso}', [RecursoController::class, 'destroy']);
});