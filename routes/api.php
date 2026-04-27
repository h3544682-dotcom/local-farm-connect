<?php

use App\Http\Controllers\MpesaController;
use App\Http\Controllers\Api\StockImageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// M-Pesa Callbacks (Public)
Route::post('/mpesa/stk-callback', [MpesaController::class, 'stkCallback'])->name('mpesa.callback');
Route::post('/mpesa/b2c-callback', [MpesaController::class, 'b2cCallback'])->name('mpesa.b2c.callback');

// Africa's Talking USSD Callback (Public)
Route::post('/ussd/callback', [\App\Http\Controllers\UssdController::class, 'handle'])->name('api.ussd.callback');
Route::post('/ussd/buyer/callback', [\App\Http\Controllers\BuyerUssdController::class, 'handle'])->name('api.ussd.buyer.callback');

// Order Status Polling (Can be public for school project, or protected if needed)
Route::get('/order/{order}/status', function(\App\Models\Order $order) {
    return response()->json(['status' => $order->status]);
})->name('api.order.status');

// Stock Images
Route::get('/stock-images/by-category/{categoryId}', [StockImageController::class, 'byCategory'])->name('api.stock-images.by-category');

// Payment Simulation (Sandbox only)
Route::post('/simulate-payment-success', [\App\Http\Controllers\PaymentSimulationController::class, 'markAsPaid'])->name('api.simulate-payment-success');
