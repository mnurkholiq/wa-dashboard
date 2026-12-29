<?php

namespace App\Jobs;

use App\Models\OutboxMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

class SendBroadcastMessageJob implements ShouldQueue
{
    use Queueable;

    public int $outboxId;
    public int $tries = 1;

    public function __construct(int $outboxId)
    {
        $this->outboxId = $outboxId;
    }

    public function handle(): void
    {
        $outbox = OutboxMessage::with('device')->find($this->outboxId);

        if (!$outbox || $outbox->status !== 'pending') {
            return;
        }

        $device = $outbox->device;
        if (!$device || $device->status !== 'connected') {
            $outbox->update([
                'status'    => 'failed',
                'error_log' => 'Perangkat terputus saat jadwal kirim tiba.'
            ]);
            return;
        }

        if (!$device->user?->isActive()) {
            $outbox->update([
                'status'    => 'failed',
                'error_log' => 'Akun pemilik perangkat tidak aktif.'
            ]);
            return;
        }

        $absoluteImagePath = $outbox->image_path
            ? public_path($outbox->image_path)
            : null;

        try {
            $response = Http::timeout(30)->post('http://localhost:3000/api/message/send', [
                'sessionName'  => $device->session_name,
                'targetNumber' => $outbox->target_number,
                'message'      => $outbox->message,
                'imagePath'    => $absoluteImagePath,
                'sendMode'     => $outbox->send_mode ?? 'text_only',
            ]);

            if ($response->successful() && $response->json('status') === true) {
                $outbox->update([
                    'status'  => 'sent',
                    'sent_at' => now(),
                ]);
                return;
            }

            $outbox->update([
                'status'    => 'failed',
                'error_log' => $response->json('message') ?? 'Gagal dari Node.js',
            ]);
        } catch (\Exception $e) {
            $outbox->update([
                'status'    => 'failed',
                'error_log' => 'Koneksi gagal: ' . $e->getMessage(),
            ]);
        }
    }
}