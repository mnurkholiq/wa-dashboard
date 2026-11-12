<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DeviceController extends Controller
{
    // Node.js URL (Sebaiknya letakkan di .env nantinya, misal: NODE_WA_URL=http://localhost:3000)
    private $nodeUrl = 'http://localhost:3000';

    /**
     * Memulai pembuatan sesi baru di Node.js
     */
    public function addDevice(Request $request)
    {
        // 1. Buat record device baru di MySQL (Asumsi user_id 1 untuk testing)
        // Gunakan nama sesi yang unik, misal gabungan user_id dan random string
        $sessionName = 'session_usr1_' . Str::random(5); 
        
        $device = Device::create([
            'user_id' => 1, 
            'session_name' => $sessionName,
            'status' => 'disconnected'
        ]);

        // 2. Tembak API Node.js untuk memulai sesi Baileys
        $response = Http::post("{$this->nodeUrl}/api/session/start", [
            'deviceId' => $device->id,
            'sessionName' => $sessionName
        ]);

        if ($response->successful()) {
            return response()->json([
                'status' => true,
                'message' => 'Sesi berhasil dibuat. Menyiapkan QR Code...',
                'session_name' => $sessionName
            ]);
        }

        return response()->json(['status' => false, 'message' => 'Gagal menghubungi server Node.js'], 500);
    }

    /**
     * Mengambil QR Code (Base64) dari Node.js untuk dirender di Web
     */
    public function getQrCode($sessionName)
    {
        $response = Http::get("{$this->nodeUrl}/api/session/qr/{$sessionName}");

        if ($response->status() === 200) {
            return response()->json([
                'status' => true,
                'qr_code' => $response->json('qr_code') // Ini adalah string base64 gambar QR
            ]);
        } elseif ($response->status() === 202) {
            return response()->json(['status' => 'waiting', 'message' => 'QR belum siap...']);
        }

        return response()->json(['status' => false, 'message' => 'Sesi tidak ditemukan atau sudah login'], 404);
    }
}