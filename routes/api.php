<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\ServiceSubmissionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;
use SergiX44\Nutgram\Nutgram;

Route::post('/webhook', fn (Nutgram $bot) => $bot->run());

Route::prefix('users')->group(function () {
    Route::controller(UserController::class)->group(function () {
        Route::post('auth', 'auth');
        Route::get('{userId}', 'show')->middleware(['auth:sanctum'])->whereNumber('userId');
        Route::post('{userId}/block', 'block')->middleware(['auth:sanctum'])->whereNumber('userId');
        Route::delete('{userId}/block', 'unblock')->middleware(['auth:sanctum'])->whereNumber('userId');

        Route::prefix('me')->middleware(['auth:sanctum'])->group(function () {
            Route::patch('', 'update');
            Route::get('services', 'services');
            Route::get('services/{serviceId}', 'showService')->whereNumber('serviceId');
            Route::get('chats', 'chats');
        });
    });
});

Route::prefix('chats')->middleware(['auth:sanctum'])->group(function () {
    Route::controller(ChatController::class)->group(function () {
        Route::get('{chatId}', 'show')->whereNumber('chatId');
        Route::post('{chatId}/message', 'sendMessage')->middleware('idempotent')->whereNumber('chatId');
        Route::post('{chatId}/read', 'markAsRead')->middleware('idempotent')->whereNumber('chatId');
    });
});

Route::prefix('service-submissions')->middleware(['auth:sanctum'])->group(function () {
    Route::controller(ServiceSubmissionController::class)->group(function () {
        Route::post('', 'store')->middleware('idempotent');
        Route::patch('{submissionId}', 'update')->whereNumber('submissionId');
        Route::delete('{submissionId}', 'destroy')->whereNumber('submissionId');
        Route::delete('{submissionId}/media/{mediaId}', 'destroyMedia')->whereNumber(['submissionId', 'mediaId']);
        Route::get('', 'index');
        Route::get('{submissionId}', 'show')->whereNumber('submissionId');
    });
});

Route::prefix('services')->middleware(['auth:sanctum'])->group(function () {
    Route::controller(ServiceController::class)->group(function () {
        Route::get('', 'index');
        Route::get('{serviceId}', 'show')->whereNumber('serviceId');
        Route::delete('{serviceId}', 'destroy')->whereNumber('serviceId');
        Route::delete('{serviceId}/media/{mediaId}', 'destroyMedia')->whereNumber(['serviceId', 'mediaId']);
        Route::post('{serviceId}/responses', 'respond')->middleware('idempotent')->whereNumber('serviceId');
    });
});

Route::prefix('media')->middleware(['auth:sanctum'])->group(function () {
    Route::controller(MediaController::class)->group(function () {
        Route::post('', 'store')->middleware('idempotent');
    });
});

Route::prefix('categories')->middleware(['auth:sanctum'])->group(function () {
    Route::controller(CategoryController::class)->group(function () {
        Route::get('', 'index');
    });
});
