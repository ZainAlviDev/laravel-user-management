<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    App\Http\Route::register(AccessController::class);
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/units/{unit}/departments', [UserController::class, 'departments'])->whereNumber('unit');
    Route::post('/users', [UserController::class, 'store']);
    Route::post('/users/{target}', [UserController::class, 'update'])->whereNumber('target');
    Route::post('/users/{target}/delete', [UserController::class, 'destroy'])->whereNumber('target');
    Route::get('/', HomeController::class)->name('home');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
});
