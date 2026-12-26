<div class="flex flex-wrap items-center justify-between gap-2 mb-2">
    <span class="text-xs text-gray-500">{{ $messages->total() }} pesan</span>
    <div class="flex flex-wrap gap-2">
        @if($failedCount > 0)
            <button type="button" data-outbox-action="retry-failed" data-count="{{ $failedCount }}"
                class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-blue-600 hover:bg-blue-700 text-white">Kirim Ulang Semua Gagal ({{ $failedCount }})</button>
        @endif
        @if($messages->total() > 0)
            <button type="button" data-outbox-action="clear"
                class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-red-50 hover:bg-red-100 text-red-700">Hapus Riwayat</button>
        @endif
    </div>
</div>
<div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase">
                <th class="py-3 px-2">Tujuan</th>
                <th class="py-3 px-2">Pesan & Format</th>
                <th class="py-3 px-2">Waktu</th>
                <th class="py-3 px-2">Status</th>
                <th class="py-3 px-2"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 text-sm">
            @forelse($messages as $msg)
                <tr class="hover:bg-gray-50/70">
                    <td class="py-3 px-2 font-mono text-xs text-gray-700 align-top">+{{ $msg->target_number }}</td>
                    <td class="py-3 px-2 text-xs text-gray-600 align-top">
                        @if(($msg->send_mode ?? 'text_only') !== 'text_only')
                            <span class="inline-block mb-1 px-1.5 py-0.5 rounded bg-purple-100 text-purple-700 text-[10px] font-semibold">
                                @if($msg->send_mode === 'image_caption') Gambar + Caption
                                @elseif($msg->send_mode === 'image_and_text_separate') Gambar & Teks Terpisah
                                @else Gambar Saja @endif
                            </span>
                        @endif
                        <p class="max-w-[13rem] truncate" title="{{ $msg->message }}">{{ $msg->message ?: '[Gambar]' }}</p>
                        @if($msg->error_log)
                            <p class="max-w-[13rem] break-words text-[11px] text-red-500 mt-0.5">{{ $msg->error_log }}</p>
                        @endif
                    </td>
                    <td class="py-3 px-2 text-xs text-gray-500 align-top whitespace-nowrap">{{ ($msg->sent_at ?? $msg->created_at)?->format('d/m/Y H:i') }}</td>
                    <td class="py-3 px-2 align-top">
                        @if($msg->status === 'sent')
                            <span class="px-2 py-0.5 text-xs font-semibold rounded bg-green-100 text-green-700">Terkirim</span>
                        @elseif($msg->status === 'failed')
                            <span class="px-2 py-0.5 text-xs font-semibold rounded bg-red-100 text-red-700">Gagal</span>
                        @else
                            <span class="px-2 py-0.5 text-xs font-semibold rounded bg-yellow-100 text-yellow-700">Antrean</span>
                        @endif
                    </td>
                    <td class="py-3 px-2 align-top text-right text-xs whitespace-nowrap">
                        @if($msg->status === 'failed')
                            <button type="button" data-outbox-action="retry" data-id="{{ $msg->id }}" class="text-blue-600 hover:underline mr-2">Kirim Ulang</button>
                        @endif
                        <button type="button" data-outbox-action="delete" data-id="{{ $msg->id }}" data-status="{{ $msg->status }}" class="text-red-500 hover:underline">{{ in_array($msg->status, ['sent', 'failed']) ? 'Hapus' : 'Batalkan' }}</button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-6 text-center text-xs text-gray-400">Tidak ada riwayat pesan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if($messages->hasPages())
    <div class="flex items-center justify-between mt-4 text-xs text-gray-600">
        <button type="button" data-outbox-page="{{ $messages->currentPage() - 1 }}" @disabled($messages->onFirstPage())
            class="px-3 py-1.5 font-semibold rounded-lg bg-gray-100 hover:bg-gray-200 disabled:opacity-40">Sebelumnya</button>
        <span>Halaman {{ $messages->currentPage() }} dari {{ $messages->lastPage() }}</span>
        <button type="button" data-outbox-page="{{ $messages->currentPage() + 1 }}" @disabled(!$messages->hasMorePages())
            class="px-3 py-1.5 font-semibold rounded-lg bg-gray-100 hover:bg-gray-200 disabled:opacity-40">Berikutnya</button>
    </div>
@endif
