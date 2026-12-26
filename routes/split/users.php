<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

Route::get('/dashboard', [AuthController::class, 'carregamentoInicial'])->name('dashboard');
Route::get('/users', [AuthController::class, 'listarUtilizadores']);
Route::get('/verUtilizador/{UtCodigo}', [AuthController::class, 'verUtilizador']);
Route::post('/atribuir-permission/{UtCodigo}', [AuthController::class, 'atribuirPermissionUser']);
Route::post('/remover-permission/{UtCodigo}', [AuthController::class, 'removerPermissionUser']);
Route::post('/reset-password/{UtCodigo}', [AuthController::class, 'resetPassword']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('/definirNovaSenha', [AuthController::class, 'definirSenha'])->middleware('auth')->name('definirNovaSenha');