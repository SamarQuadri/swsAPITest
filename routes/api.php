<?php

use App\Http\Controllers\SwsController;
use App\Http\Controllers\TestSwsController;
use Illuminate\Support\Facades\Route;

// SWS Delhi Government API Integration Routes
Route::get('/sws/handle-redirect', [SwsController::class, 'handleSwsRedirect']);
Route::get('/sws/test', [SwsController::class, 'testSwsIntegration']);
Route::post('/sws/profile', [SwsController::class, 'getProfileDirect']);

// If you want the same endpoint structure as SWS
Route::post('/SwsService/getswsprofile', [SwsController::class, 'getProfileDirect']);

Route::post('/sws/test-decrypt', [TestSwsController::class, 'decryptToken']);
Route::post('/sws/test-api', [TestSwsController::class, 'callSwsApi']);
