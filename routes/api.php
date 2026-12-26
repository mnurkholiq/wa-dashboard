<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ApiMessageController;
use App\Http\Controllers\Api\WebhookController;

Route::middleware('api.key')->prefix('v1')->group(function () {
    Route::post('/send-message', [ApiMessageController::class, 'send']);
});

// Dipanggil Node.js engine saat ada pesan masuk
Route::post('/webhook/incoming-message', [WebhookController::class, 'incoming'])->middleware('local.only');
