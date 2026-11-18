<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DeviceController;

Route::get('/', function () {
    return redirect('/devices');
});

Route::get('/devices', [DeviceController::class, 'index']);
Route::post('/device/add', [DeviceController::class, 'addDevice']);
Route::get('/device/qr/{sessionName}', [DeviceController::class, 'getQrCode']);
Route::get('/device/status/{sessionName}', [DeviceController::class, 'checkStatus']);
Route::post('/device/{id}/disconnect', [DeviceController::class, 'disconnectDevice']);
Route::post('/device/{id}/reconnect', [DeviceController::class, 'reconnectDevice']);
Route::delete('/device/{id}', [DeviceController::class, 'deleteDevice']);
Route::post('/message/send', [DeviceController::class, 'sendMessage']);