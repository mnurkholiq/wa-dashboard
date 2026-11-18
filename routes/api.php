<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ApiMessageController;

Route::middleware('api.key')->prefix('v1')->group(function () {
    Route::post('/send-message', [ApiMessageController::class, 'send']);
});