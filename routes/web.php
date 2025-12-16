<?php

use App\Http\Controllers\SwsServiceController;
use App\Http\Controllers\TestAllAPIController;
use App\Http\Controllers\TestSwsController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/apitest', function () {
    return view('apitest');
});

// SWS Delhi Government API Integration
Route::post('/sws/profile', [SwsServiceController::class, 'getSwsProfile']);
Route::get('/sws/test', [SwsServiceController::class, 'testSwsIntegration']);

// If you need to mimic the exact same endpoint structure:
Route::post('/SwsService/getswsprofile', [SwsServiceController::class, 'getSwsProfile']);

Route::get('/test-sws', [TestSwsController::class, 'testPage'])->name('test.sws');

Route::post('/test-sws/handle', [TestSwsController::class, 'handleTest'])->name('test.sws.handle');

Route::get('/test-fullsws', [TestAllAPIController::class, 'testPage'])->name('test.sws');

Route::post('/test-fullsws/handle', [TestAllAPIController::class, 'handleTest'])->name('test.sws.handle');


// // SWS Integration Routes
// Route::get('/sws-form', [SwsRegistrationController::class, 'showRegistrationForm'])->name('sws.registration.form');