<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DeviceController;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/device/add', [DeviceController::class, 'addDevice']);
Route::get('/device/qr/{sessionName}', [DeviceController::class, 'getQrCode']);
Route::get('/devices', function () {
    return view('devices'); // Kita akan membuat file devices.blade.php
});