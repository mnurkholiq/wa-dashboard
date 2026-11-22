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
                'error_log' => 'Perangkat pengirim terputus saat jadwal kirim tiba.'
            ]);
            return;
        }

        try {
            $response = Http::timeout(20)->post('http://localhost:3000/api/message/send', [
                'sessionName'  => $device->session_name,
                'targetNumber' => $outbox->target_number,
                'message'      => $outbox->message,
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
                'error_log' => $response->json('message') ?? 'Gagal mengirim dari Node.js',
            ]);
        } catch (\Exception $e) {
            $outbox->update([
                'status'    => 'failed',
                'error_log' => 'Koneksi ke Node.js gagal: ' . $e->getMessage(),
            ]);
        }
    }
}