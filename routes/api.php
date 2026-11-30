<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\v1\MpesaInstantPaymentController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Safaricom public endpoint access paths matrix
Route::prefix('v1/mpesa')->group(function () {
    Route::post('/stk-push', [MpesaInstantPaymentController::class, 'initiateStkPush']);
    Route::post('/callback', [MpesaInstantPaymentController::class, 'handleCallback']);
});
