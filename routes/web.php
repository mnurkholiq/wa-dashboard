<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeviceController;

Route::get('/', function () {
    return redirect('/devices');
});

// Rute Tamu (Belum Login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Rute Terproteksi (Wajib Login)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/api-key/regenerate', [AuthController::class, 'regenerateApiKey']);

    Route::get('/devices', [DeviceController::class, 'index']);
    Route::post('/device/add', [DeviceController::class, 'addDevice']);
    Route::get('/device/qr/{sessionName}', [DeviceController::class, 'getQrCode']);
    Route::get('/device/status/{sessionName}', [DeviceController::class, 'checkStatus']);
    Route::post('/device/{id}/disconnect', [DeviceController::class, 'disconnectDevice']);
    Route::post('/device/{id}/reconnect', [DeviceController::class, 'reconnectDevice']);
    Route::delete('/device/{id}', [DeviceController::class, 'deleteDevice']);
    Route::post('/message/send', [DeviceController::class, 'sendMessage']);    
    Route::post('/message/broadcast', [DeviceController::class, 'broadcast']);
});