<?php

use App\Http\Controllers\Api\UsageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\DashboardController;

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/merchants/{merchant}/dashboard', [DashboardController::class, 'show']);
});
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'throttle:usage-api'])->group(function () {
    Route::post('/usage', [UsageController::class, 'store']);
});