<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DeviceController;
use App\Models\AutoReply;
use App\Models\Device;
use App\Models\InboxMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class WebhookController extends Controller
{
    private $nodeUrl = 'http://localhost:3000';

    // Pengaman agar dua bot tidak saling membalas tanpa henti
    private const MAX_REPLIES = 10;
    private const REPLY_WINDOW_MINUTES = 10;

    // Pesan lama (mis. menumpuk saat server mati) dicatat, tetapi tidak dibalas otomatis
    private const MAX_AGE_MINUTES = 10;

    public function incoming(Request $request)
    {
        $data = $request->validate([
            'sessionName'  => 'required|string|max:100',
            'messageId'    => 'required|string|max:100',
            'senderJid'    => 'required|string|max:100',
            'senderNumber' => 'nullable|string|max:30',
            'senderName'   => 'nullable|string',
            'messageType'  => 'required|string|max:30',
            'message'      => 'nullable|string',
            'timestamp'    => 'nullable|integer|min:1',
        ]);

        $device = Device::where('session_name', $data['sessionName'])->first();
        if (!$device) {
            return response()->json(['status' => false, 'message' => 'Perangkat tidak ditemukan.'], 404);
        }

        if (!$device->user?->isActive()) {
            return response()->json(['status' => false, 'message' => 'Akun pemilik perangkat tidak aktif.'], 403);
        }

        $receivedAt = isset($data['timestamp'])
            ? Carbon::createFromTimestamp($data['timestamp'], config('app.timezone'))
            : now();

        // Pesan yang sama bisa diteruskan ulang oleh WhatsApp, jadi simpan sekali saja
        $inbox = InboxMessage::createOrFirst(
            ['device_id' => $device->id, 'message_id' => $data['messageId']],
            [
                'user_id'       => $device->user_id,
                'sender_jid'    => $data['senderJid'],
                'sender_number' => $data['senderNumber'] ?? null,
                'sender_name'   => isset($data['senderName']) ? mb_substr($data['senderName'], 0, 150) : null,
                'message_type'  => $data['messageType'],
                'message'       => mb_strcut($data['message'] ?? '', 0, 65000),
                'received_at'   => $receivedAt,
            ]
        );

        if (!$inbox->wasRecentlyCreated) {
            return response()->json(['status' => true, 'message' => 'Pesan sudah pernah diproses.']);
        }

        if ($receivedAt->gt(now()->subMinutes(self::MAX_AGE_MINUTES))) {
            $this->autoReply($device, $inbox);
        }

        $this->forwardToWebhook($device, $inbox);

        return response()->json(['status' => true, 'message' => 'Pesan masuk diproses.']);
    }

    private function autoReply(Device $device, InboxMessage $inbox): void
    {
        $rule = AutoReply::findMatch($device, (string) $inbox->message);
        if (!$rule) {
            return;
        }

        $recentReplies = InboxMessage::where('device_id', $device->id)
            ->where('sender_jid', $inbox->sender_jid)
            ->where('reply_type', 'auto')
            ->where('replied_at', '>=', now()->subMinutes(self::REPLY_WINDOW_MINUTES))
            ->count();

        if ($recentReplies >= self::MAX_REPLIES) {
            $inbox->update(['reply_error' => 'Auto-reply ditahan: terlalu banyak balasan ke pengirim ini.']);
            return;
        }

        // Spintax dulu, agar nama pengirim yang memuat kurung kurawal tidak ikut diproses
        $reply = str_replace(['{nama}', '{nomor}'], ['[[nama]]', '[[nomor]]'], $rule->reply_message);
        $reply = DeviceController::parseSpintax($reply);
        $reply = str_replace(
            ['[[nama]]', '[[nomor]]'],
            [$inbox->sender_name ?: 'Kak', $inbox->sender_number ?: '-'],
            $reply
        );

        try {
            $response = Http::timeout(15)->post("{$this->nodeUrl}/api/message/send", [
                'sessionName'  => $device->session_name,
                'targetNumber' => $inbox->sender_number,
                'targetJid'    => $inbox->sender_jid,
                'message'      => $reply,
                'sendMode'     => 'text_only',
            ]);

            if ($response->successful() && $response->json('status') === true) {
                $inbox->update([
                    'reply_type'    => 'auto',
                    'reply_message' => $reply,
                    'replied_at'    => now(),
                ]);
                return;
            }

            $inbox->update(['reply_error' => $response->json('message') ?? 'Gagal dari Node.js']);
        } catch (\Exception $e) {
            $inbox->update(['reply_error' => 'Koneksi gagal: ' . $e->getMessage()]);
        }
    }

    private function forwardToWebhook(Device $device, InboxMessage $inbox): void
    {
        $user = $device->user;
        if (empty($user->webhook_url)) {
            return;
        }

        try {
            $response = Http::connectTimeout(3)->timeout(5)
                ->withHeaders(['X-API-KEY' => (string) $user->api_key])
                ->post($user->webhook_url, [
                    'event'         => 'incoming_message',
                    'session_name'  => $device->session_name,
                    'device_number' => $device->whatsapp_number,
                    'message_id'    => $inbox->message_id,
                    'sender_number' => $inbox->sender_number,
                    'sender_name'   => $inbox->sender_name,
                    'message_type'  => $inbox->message_type,
                    'message'       => $inbox->message,
                    'auto_reply'    => $inbox->reply_message,
                    'received_at'   => $inbox->received_at?->toIso8601String(),
                ]);

            $inbox->update(['webhook_status' => $response->successful() ? 'sent' : 'failed']);
        } catch (\Exception $e) {
            $inbox->update(['webhook_status' => 'failed']);
        }
    }
}
