<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DisposalController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmailSettingsController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [DocumentController::class, 'index'])->name('documents.index');
    Route::delete('/documentos/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    Route::get('/upload', [UploadController::class, 'create'])->name('upload.create');
    Route::post('/upload', [UploadController::class, 'store'])->name('upload.store');

    Route::get('/estatisticas', [StatisticsController::class, 'index'])->name('statistics.index');

    Route::get('/descarte', [DisposalController::class, 'index'])->name('disposal.index');
    Route::get('/descarte/novo', [DisposalController::class, 'create'])->name('disposal.create');
    Route::post('/descarte', [DisposalController::class, 'store'])->name('disposal.store');
    Route::get('/descarte/relatorio', [DisposalController::class, 'report'])->name('disposal.report');

    Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
    Route::get('/usuarios/novo', [UserController::class, 'create'])->name('users.create');
    Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');

    Route::get('/config-email', [EmailSettingsController::class, 'index'])->name('email-settings.index');
    Route::post('/config-email', [EmailSettingsController::class, 'update'])->name('email-settings.update');
    Route::post('/config-email/remetentes', [EmailSettingsController::class, 'storeSender'])->name('email-settings.senders.store');
    Route::delete('/config-email/remetentes/{sender}', [EmailSettingsController::class, 'destroySender'])->name('email-settings.senders.destroy');
    Route::post('/config-email/verificar-agora', [EmailSettingsController::class, 'runNow'])->name('email-settings.run-now');
});
