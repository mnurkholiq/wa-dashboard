<?php

namespace App\Http\Controllers;

use App\Jobs\SendBroadcastMessageJob;
use App\Models\OutboxMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OutboxController extends Controller
{
    private const PER_PAGE = 25;

    // Jeda acak antar pesan saat kirim ulang massal, sama dengan nilai awal form broadcast
    private const RETRY_MIN_DELAY = 5;
    private const RETRY_MAX_DELAY = 15;

    // Potongan HTML tabel riwayat, dipanggil berkala oleh halaman /devices
    public function index(Request $request)
    {
        $filters = $this->validateFilters($request, ['page' => 'nullable|integer|min:1']);

        return view('partials.outbox', self::historyData(Auth::id(), $filters));
    }

    public static function historyData(int $userId, array $filters = []): array
    {
        $query = self::filteredQuery($userId, $filters)->orderBy('id', 'desc');

        $messages = (clone $query)->paginate(self::PER_PAGE, ['*'], 'page', $filters['page'] ?? 1);
        if ($messages->isEmpty() && $messages->total() > 0) {
            // Halaman terakhir baru saja kosong karena dihapus
            $messages = $query->paginate(self::PER_PAGE, ['*'], 'page', $messages->lastPage());
        }

        return [
            'messages'    => $messages,
            'failedCount' => self::filteredQuery($userId, ['status' => 'failed'] + $filters)->count(),
        ];
    }

    public function destroy($id)
    {
        OutboxMessage::where('user_id', Auth::id())->findOrFail($id)->delete();

        return response()->json(['status' => true, 'message' => 'Pesan berhasil dihapus dari riwayat.']);
    }

    // Hapus riwayat sesuai filter aktif. Pesan yang masih antre tidak ikut dihapus.
    public function clear(Request $request)
    {
        $deleted = self::filteredQuery(Auth::id(), $this->validateFilters($request))
            ->whereIn('status', ['sent', 'failed'])
            ->delete();

        return response()->json(['status' => true, 'message' => "{$deleted} riwayat pesan berhasil dihapus."]);
    }

    public function retry($id)
    {
        $outbox = OutboxMessage::with('device')->where('user_id', Auth::id())->findOrFail($id);

        if ($outbox->device?->status !== 'connected') {
            return response()->json([
                'status'  => false,
                'message' => 'Perangkat pengirim pesan ini belum terhubung. Hubungkan kembali lalu coba lagi.',
            ], 422);
        }

        if (!$this->requeue($outbox->id, 0)) {
            return response()->json(['status' => false, 'message' => 'Hanya pesan gagal yang bisa dikirim ulang.'], 422);
        }

        return response()->json(['status' => true, 'message' => 'Pesan masuk antrean kirim ulang.']);
    }

    // Kirim ulang semua pesan gagal pada rentang tanggal yang sedang dipilih
    public function retryFailed(Request $request)
    {
        $failed = self::filteredQuery(Auth::id(), ['status' => 'failed'] + $this->validateFilters($request))
            ->with('device')
            ->orderBy('id')
            ->get();

        $delay = 0;
        $queued = 0;
        $skipped = 0;

        foreach ($failed as $outbox) {
            if ($outbox->device?->status !== 'connected') {
                $skipped++;
                continue;
            }

            if ($this->requeue($outbox->id, $delay)) {
                $queued++;
                $delay += random_int(self::RETRY_MIN_DELAY, self::RETRY_MAX_DELAY);
            }
        }

        $message = "{$queued} pesan masuk antrean kirim ulang.";
        if ($skipped > 0) {
            $message .= " {$skipped} pesan dilewati karena perangkat pengirimnya belum terhubung.";
        }

        return response()->json(['status' => $queued > 0, 'message' => $message], $queued > 0 ? 200 : 422);
    }

    // Syarat status = failed pada UPDATE mencegah pesan terkirim ganda jika tombol diklik dua kali
    private function requeue(int $id, int $delaySeconds): bool
    {
        $updated = OutboxMessage::where('id', $id)
            ->where('status', 'failed')
            ->update(['status' => 'pending', 'error_log' => null]);

        if ($updated === 0) {
            return false;
        }

        SendBroadcastMessageJob::dispatch($id)->delay(now()->addSeconds($delaySeconds));

        return true;
    }

    // Tanggal memakai sent_at; pesan yang belum terkirim memakai tanggal dibuat
    private static function filteredQuery(int $userId, array $filters): Builder
    {
        $date = DB::raw('COALESCE(sent_at, created_at)');

        return OutboxMessage::where('user_id', $userId)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['date_from'] ?? null, fn ($q, $from) => $q->whereDate($date, '>=', $from))
            ->when($filters['date_to'] ?? null, fn ($q, $to) => $q->whereDate($date, '<=', $to));
    }

    private function validateFilters(Request $request, array $extra = []): array
    {
        return $request->validate($extra + [
            'status'    => 'nullable|in:pending,sent,failed',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to'   => 'nullable|date_format:Y-m-d',
        ]);
    }
}
