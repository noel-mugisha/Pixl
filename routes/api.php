<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('v1.')->group(function () {

    Route::get('/health', function () {
        return response()->json(['status' => 'ok']);
    })->name('health');

    Route::prefix('auth')->name('auth.')
        ->group(function () {
            Route::post('/login', [AuthController::class, 'login'])
                ->middleware('throttle:login')
                ->name('login');
        });

    Route::middleware('auth:sanctum')->group(function () {
        Route::prefix('auth')->name('auth.')
            ->group(function () {
                Route::get('/me', [AuthController::class, 'me'])
                    ->name('me');

                Route::post('/logout', [AuthController::class, 'logout'])
                    ->name('logout');
            });

        Route::prefix('profile')->name('profile.')
            ->group(function () {
                Route::get('{profile:handle}', [ProfileController::class, 'show'])
                    ->name('show');

                Route::get('{profile:handle}/posts', [ProfileController::class, 'profilePosts'])
                    ->name('posts');

                Route::get('{profile:handle}/posts/{post}', [PostController::class, 'show'])
                    ->scopeBindings()
                    ->name('post');
            });

        Route::prefix('posts')->name('posts.')
            ->group(function () {});
    });
});

Route::get('/user', [AuthController::class, 'me'])
    ->middleware('auth:sanctum');
