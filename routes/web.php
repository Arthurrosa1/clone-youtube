<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/video', VideoController::class)->name('video');

// Endereços da versão estática, mantidos para não quebrar links antigos.
Route::permanentRedirect('/pi.html', '/');
Route::permanentRedirect('/index.html', '/video');
