<?php

use App\Http\Controllers\BankTransferController;
use App\Http\Controllers\CmiPaymentController;
use App\Http\Controllers\CompanyBankAccountController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/cmi/callback', [CmiPaymentController::class, 'callback']);

Route::middleware('gateway.auth')->group(function () {

    Route::get('/payments', [PaymentController::class, 'index']);
    Route::put('/payments/{payment}/status', [PaymentController::class, 'resolve']);
    
    Route::post('/payments/cmi/initiate', [CmiPaymentController::class, 'initiate']);

    Route::get('/me/payments', [PaymentController::class, 'userHistory']);
    Route::get('/me/payments/{payment}', [PaymentController::class, 'userShow']);

    Route::post('/payments/bank-transfer/upload-url', [BankTransferController::class, 'getUploadUrl']);
    Route::post('/payments/bank-transfer', [BankTransferController::class, 'submit']);

    Route::get('/company-bank-accounts', [CompanyBankAccountController::class, 'getActiveAccounts']);
    Route::prefix('admin/company-bank-accounts')->group(function () {
        Route::get('/', [CompanyBankAccountController::class, 'index']);
        Route::post('/', [CompanyBankAccountController::class, 'store']);
        Route::get('/{companyBankAccount}', [CompanyBankAccountController::class, 'show']);
        Route::patch('/{companyBankAccount}', [CompanyBankAccountController::class, 'update']);
        Route::patch('/{companyBankAccount}/status', [CompanyBankAccountController::class, 'updateStatus']);
    });
});
