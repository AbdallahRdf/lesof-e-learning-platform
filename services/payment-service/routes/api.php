<?php

use App\Http\Controllers\BankTransferController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware('gateway.auth')->group(function () {

    Route::get('/payments', [PaymentController::class, 'index']);
    Route::put('/payments/{payment}/status', [PaymentController::class, 'resolve']);

    Route::post('/payments/bank-transfer/upload-url', [BankTransferController::class, 'getUploadUrl']);
    Route::post('/payments/bank-transfer', [BankTransferController::class, 'submit']);
});
