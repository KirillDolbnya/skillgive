<?php

use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\CategoryController;
use Illuminate\Support\Facades\Route;
use SergiX44\Nutgram\Nutgram;

Route::post('/webhook', fn (Nutgram $bot) => $bot->run());

Route::prefix('users')->group(function () {
    Route::controller(UserController::class)->group(function () {
        Route::post('auth', 'auth');
    });
});

Route::prefix('categories')->group(function () {
    Route::controller(CategoryController::class)->group(function () {
        Route::get('', 'index');
    });
});
