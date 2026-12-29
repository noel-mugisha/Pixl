<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('v1.')->group(function () {

    Route::get('/health', function () {
        return response()->json(['status' => 'ok']);
    })->name('health');

    Route::get('{profile:handle}', [ProfileController::class, 'show'])
        ->name('profile.show');

});


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
