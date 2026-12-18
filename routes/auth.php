<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:register');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login');

    Route::get('login/link/{user}', [AuthenticatedSessionController::class, 'link'])
        ->middleware(['signed', 'throttle:login'])
        ->name('login.link');
});

// The code step also serves signed-in users proving an unverified email.
Route::get('login/code', [AuthenticatedSessionController::class, 'showCode'])
    ->name('login.code');

Route::post('login/code', [AuthenticatedSessionController::class, 'verify'])
    ->middleware('throttle:login');

Route::post('login/code/resend', [AuthenticatedSessionController::class, 'resend'])
    ->middleware('throttle:login')
    ->name('login.code.resend');

Route::middleware('auth')->group(function () {
    Route::get('verify-email', [EmailVerificationPromptController::class, 'show'])
        ->name('verification.notice');

    Route::post('verify-email', [EmailVerificationPromptController::class, 'send'])
        ->middleware('throttle:login')
        ->name('verification.send');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
