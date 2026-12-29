<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\OutboxMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class ApiMessageController extends Controller
{
    private $nodeUrl = 'http://localhost:3000';

    public function send(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $keyDevice = $request->attributes->get('auth_device');

        // 1. Validasi payload JSON
        $validator = Validator::make($request->all(), [
            'target_number' => 'required|string|max:20',
            'message'       => 'required|string',
            'session_name'  => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        // 2. Cari perangkat milik user ini yang sedang connected
        $deviceQuery = Device::where('user_id', $user->id)
            ->where('status', 'connected');

        if ($keyDevice) {
            $deviceQuery->whereKey($keyDevice->id);
        }

        if ($request->filled('session_name')) {
            $deviceQuery->where('session_name', $request->session_name);
        }

        $device = $deviceQuery->first();

        if (!$device) {
            return response()->json([
                'status'  => false,
                'message' => $keyDevice
                    ? 'Perangkat pemilik API key ini tidak terhubung, atau session_name tidak cocok.'
                    : 'Tidak ada perangkat WhatsApp yang terhubung pada akun Anda.'
            ], 404);
        }

        // 3. Catat ke tabel outbox_messages
        $outbox = OutboxMessage::create([
            'user_id'       => $user->id,
            'device_id'     => $device->id,
            'target_number' => $request->target_number,
            'message'       => $request->message,
            'status'        => 'pending'
        ]);

        // 4. Teruskan perintah kirim ke microservice Node.js
        try {
            $response = Http::timeout(15)->post("{$this->nodeUrl}/api/message/send", [
                'sessionName'  => $device->session_name,
                'targetNumber' => $request->target_number,
                'message'      => $request->message
            ]);

            if ($response->successful() && $response->json('status') === true) {
                $outbox->update([
                    'status'  => 'sent',
                    'sent_at' => now()
                ]);

                return response()->json([
                    'status'  => true,
                    'message' => 'Pesan berhasil dikirim',
                    'data'    => [
                        'message_id'    => $outbox->id,
                        'sender'        => $device->whatsapp_number,
                        'target_number' => $request->target_number,
                        'status'        => 'sent'
                    ]
                ], 200);
            }

            $errorMsg = $response->json('message') ?? 'Gagal mengirim pesan dari engine WhatsApp.';
            $outbox->update([
                'status'    => 'failed',
                'error_log' => $errorMsg
            ]);

            return response()->json([
                'status'  => false,
                'message' => $errorMsg
            ], 400);

        } catch (\Exception $e) {
            $outbox->update([
                'status'    => 'failed',
                'error_log' => $e->getMessage()
            ]);

            return response()->json([
                'status'  => false,
                'message' => 'Layanan WhatsApp Engine sedang tidak dapat dihubungi.'
            ], 502);
        }
    }
}
