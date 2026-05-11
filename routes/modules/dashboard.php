<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PosController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
