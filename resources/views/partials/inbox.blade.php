@forelse($inbox as $msg)
    <tr class="border-b border-gray-100 align-top">
        <td class="py-3 pr-3 whitespace-nowrap text-gray-500">{{ $msg->received_at?->format('d/m/Y H:i') }}</td>
        <td class="py-3 pr-3">
            <p class="font-semibold text-gray-800">{{ $msg->sender_name ?: 'Tanpa Nama' }}</p>
            <p class="text-gray-500">{{ $msg->sender_number ? '+' . $msg->sender_number : 'Nomor disembunyikan' }}</p>
            <p class="text-[10px] font-mono text-gray-400">{{ $msg->device?->session_name }}</p>
        </td>
        <td class="py-3 pr-3 max-w-xs">
            @if($msg->message_type !== 'text')
                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-100 text-blue-800">{{ $msg->message_type }}</span>
            @endif
            <p class="whitespace-pre-line break-words">{{ $msg->message }}</p>
        </td>
        <td class="py-3 pr-3 max-w-xs">
            @if($msg->reply_type)
                <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $msg->reply_type === 'auto' ? 'bg-green-100 text-green-700' : 'bg-purple-100 text-purple-700' }}">{{ $msg->reply_type === 'auto' ? 'Otomatis' : 'Manual' }}</span>
                <p class="whitespace-pre-line break-words text-gray-600">{{ $msg->reply_message }}</p>
            @elseif($msg->reply_error)
                <p class="text-red-600 break-words">{{ $msg->reply_error }}</p>
            @else
                <span class="text-gray-400">Belum dibalas</span>
            @endif
        </td>
        <td class="py-3 pr-3">
            @if($msg->webhook_status === 'sent')
                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-green-100 text-green-700">Terkirim</span>
            @elseif($msg->webhook_status === 'failed')
                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-red-100 text-red-700">Gagal</span>
            @else
                <span class="text-gray-400">-</span>
            @endif
        </td>
        <td class="py-3 text-right">
            <button type="button" data-reply-id="{{ $msg->id }}" data-reply-name="{{ $msg->sender_name ?: $msg->sender_number }}" data-reply-text="{{ $msg->message }}"
                class="px-3 py-1.5 font-semibold rounded-lg bg-green-600 hover:bg-green-700 text-white">Balas</button>
        </td>
    </tr>
@empty
    <tr><td colspan="6" class="py-8 text-center text-gray-400">Belum ada pesan masuk.</td></tr>
@endforelse
