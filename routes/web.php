<?php

use App\Http\Controllers\AutoReplyController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\ContactController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\OutboxController;
use App\Http\Controllers\UserController;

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
// auth.session mengeluarkan sesi lama setelah kata sandi diganti atau direset
Route::middleware(['auth', 'auth.session', 'account.active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [AuthController::class, 'showChangePassword']);
    Route::put('/password', [AuthController::class, 'changePassword']);
    Route::post('/api-key/regenerate', [AuthController::class, 'regenerateApiKey']);

    Route::get('/devices', [DeviceController::class, 'index']);
    Route::post('/device/add', [DeviceController::class, 'addDevice']);
    Route::get('/device/qr/{sessionName}', [DeviceController::class, 'getQrCode']);
    Route::get('/device/status/{sessionName}', [DeviceController::class, 'checkStatus']);
    Route::post('/device/{id}/disconnect', [DeviceController::class, 'disconnectDevice']);
    Route::post('/device/{id}/reconnect', [DeviceController::class, 'reconnectDevice']);
    Route::post('/device/{id}/api-key', [DeviceController::class, 'regenerateApiKey']);
    Route::delete('/device/{id}', [DeviceController::class, 'deleteDevice']);
    Route::post('/message/send', [DeviceController::class, 'sendMessage']);    
    Route::post('/message/broadcast', [DeviceController::class, 'broadcast']);
    // Riwayat & Antrean Pesan
    Route::get('/outbox', [OutboxController::class, 'index']);
    Route::delete('/outbox', [OutboxController::class, 'clear']);
    Route::post('/outbox/retry-failed', [OutboxController::class, 'retryFailed']);
    Route::post('/outbox/{id}/retry', [OutboxController::class, 'retry']);
    Route::delete('/outbox/{id}', [OutboxController::class, 'destroy']);
    // Database Kontak & Pengelompokan
    Route::get('/contacts', [ContactController::class, 'index']);
    Route::post('/contacts/groups', [ContactController::class, 'storeGroup']);
    Route::delete('/contacts/groups/{id}', [ContactController::class, 'destroyGroup']);
    Route::post('/contacts', [ContactController::class, 'storeContact']);
    Route::post('/contacts/bulk', [ContactController::class, 'bulkAction']);
    Route::post('/contacts/merge-duplicates', [ContactController::class, 'mergeDuplicates']);
    Route::post('/contacts/import', [ContactController::class, 'import']);
    Route::put('/contacts/{id}', [ContactController::class, 'updateContact']);
    Route::delete('/contacts/{id}', [ContactController::class, 'destroyContact']);
    // Di dalam Route::middleware('auth')->group(function () { ... });
    Route::get('/templates', [TemplateController::class, 'index']);
    Route::post('/templates', [TemplateController::class, 'store']);
    Route::put('/templates/{id}', [TemplateController::class, 'update']);
    Route::delete('/templates/{id}', [TemplateController::class, 'destroy']);
    // Auto-Reply, Webhook & Kotak Masuk
    Route::get('/autoreplies', [AutoReplyController::class, 'index']);
    Route::post('/autoreplies', [AutoReplyController::class, 'store']);
    Route::put('/autoreplies/{id}', [AutoReplyController::class, 'update']);
    Route::post('/autoreplies/{id}/toggle', [AutoReplyController::class, 'toggle']);
    Route::delete('/autoreplies/{id}', [AutoReplyController::class, 'destroy']);
    Route::post('/webhook-url', [AutoReplyController::class, 'updateWebhook']);
    Route::get('/inbox/latest', [AutoReplyController::class, 'inbox']);
    Route::delete('/inbox/clear', [AutoReplyController::class, 'clearInbox']);
    Route::post('/inbox/{id}/reply', [AutoReplyController::class, 'replyInbox']);
    // Kelola Pengguna (khusus admin)
    Route::middleware('admin')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users/{id}/status', [UserController::class, 'updateStatus']);
        Route::post('/users/{id}/role', [UserController::class, 'updateRole']);
        Route::post('/users/{id}/reset-password', [UserController::class, 'resetPassword']);
        Route::delete('/users/{id}', [UserController::class, 'reject']);
    });
});