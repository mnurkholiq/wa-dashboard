<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\OutboxMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DeviceController extends Controller
{
    private $nodeUrl = 'http://localhost:3000';

    public function index()
    {
        $devices = Device::where('user_id', 1)->orderBy('id', 'desc')->get();
        $messages = OutboxMessage::with('device')
            ->where('user_id', 1)
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        return view('devices', compact('devices', 'messages'));
    }

    public function addDevice(Request $request)
    {
        $sessionName = 'session_usr1_' . Str::random(5);

        $device = Device::create([
            'user_id' => 1,
            'session_name' => $sessionName,
            'status' => 'disconnected'
        ]);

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

    public function disconnectDevice($id)
    {
        $device = Device::findOrFail($id);

        try {
            Http::timeout(10)->post("{$this->nodeUrl}/api/session/logout", [
                'sessionName' => $device->session_name
            ]);
        } catch (\Exception $e) {
            // Tetap perbarui status lokal meski Node.js sedang tidak merespons
        }

        $device->update([
            'status' => 'disconnected',
            'whatsapp_number' => null
        ]);

        return back()->with('success', "Perangkat {$device->session_name} berhasil diputuskan.");
    }

    public function reconnectDevice($id)
    {
        $device = Device::findOrFail($id);

        $device->update([
            'status' => 'connecting'
        ]);

        try {
            $response = Http::timeout(10)->post("{$this->nodeUrl}/api/session/start", [
                'deviceId' => $device->id,
                'sessionName' => $device->session_name
            ]);

            if ($response->successful()) {
                return response()->json([
                    'status' => true,
                    'message' => 'Menyiapkan QR Code...',
                    'session_name' => $device->session_name
                ]);
            }
        } catch (\Exception $e) {
            // Ditangani oleh respons error di bawah
        }

        return response()->json([
            'status' => false,
            'message' => 'Gagal menghubungi server Node.js.'
        ], 500);
    }

    public function deleteDevice($id)
    {
        $device = Device::findOrFail($id);
        $sessionName = $device->session_name;

        try {
            Http::timeout(10)->post("{$this->nodeUrl}/api/session/logout", [
                'sessionName' => $sessionName
            ]);
        } catch (\Exception $e) {
            // Abaikan jika server Node.js mati
        }

        OutboxMessage::where('device_id', $device->id)->delete();
        $device->delete();

        return back()->with('success', "Perangkat {$sessionName} berhasil dihapus.");
    }

    public function getQrCode($sessionName)
    {
        $response = Http::get("{$this->nodeUrl}/api/session/qr/{$sessionName}");

        if ($response->status() === 200) {
            return response()->json([
                'status' => true,
                'qr_code' => $response->json('qr_code')
            ]);
        } elseif ($response->status() === 202) {
            return response()->json(['status' => 'waiting', 'message' => 'QR belum siap...']);
        }

        return response()->json(['status' => false, 'message' => 'Sesi tidak ditemukan atau sudah login'], 404);
    }

    public function checkStatus($sessionName)
    {
        $device = Device::where('session_name', $sessionName)->first();
        return response()->json([
            'status' => $device ? $device->status : 'unknown',
            'whatsapp_number' => $device ? $device->whatsapp_number : null
        ]);
    }

    public function sendMessage(Request $request)
    {
        $request->validate([
            'device_id' => 'required|exists:devices,id',
            'target_number' => 'required|string|max:20',
            'message' => 'required|string'
        ]);

        $device = Device::findOrFail($request->device_id);

        // 1. Simpan ke antrean outbox_messages
        $outbox = OutboxMessage::create([
            'user_id' => 1,
            'device_id' => $device->id,
            'target_number' => $request->target_number,
            'message' => $request->message,
            'status' => 'pending'
        ]);

        // 2. Eksekusi pengiriman via Node.js
        try {
            $response = Http::post("{$this->nodeUrl}/api/message/send", [
                'sessionName' => $device->session_name,
                'targetNumber' => $request->target_number,
                'message' => $request->message
            ]);

            if ($response->successful() && $response->json('status') === true) {
                $outbox->update([
                    'status' => 'sent',
                    'sent_at' => now()
                ]);
                return back()->with('success', 'Pesan berhasil dikirim ke ' . $request->target_number);
            }

            $errorMsg = $response->json('message') ?? 'Gagal mengirim dari Node.js';
            $outbox->update([
                'status' => 'failed',
                'error_log' => $errorMsg
            ]);
            return back()->with('error', 'Gagal: ' . $errorMsg);

        } catch (\Exception $e) {
            $outbox->update([
                'status' => 'failed',
                'error_log' => $e->getMessage()
            ]);
            return back()->with('error', 'Server Node.js tidak merespons.');
        }
    }
}