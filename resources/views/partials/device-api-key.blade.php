<div class="pt-3 border-t border-gray-200/80">
    <div class="flex items-center justify-between mb-1.5">
        <label for="apiKey{{ $device->id }}" class="text-xs font-semibold text-gray-600">API Key</label>
        <form action="/device/{{ $device->id }}/api-key" method="POST" onsubmit="return confirm('Buat API key baru? Aplikasi yang memakai key lama akan berhenti mengirim sampai key-nya diganti.');">
            @csrf
            <button type="submit" class="text-xs font-semibold text-gray-500 hover:text-red-600 hover:underline">Ganti Key</button>
        </form>
    </div>
    <div class="flex items-center gap-2">
        <input type="password" id="apiKey{{ $device->id }}" value="{{ $device->api_key }}" readonly autocomplete="off" data-api-key
            class="min-w-0 flex-1 rounded-md border border-gray-300 bg-white px-2 py-1.5 text-xs font-mono text-gray-700">
        <button type="button" data-toggle-key class="px-2 py-1.5 text-xs font-semibold rounded-md bg-gray-100 hover:bg-gray-200 text-gray-700">Lihat</button>
        <button type="button" data-copy-key class="px-2 py-1.5 text-xs font-semibold rounded-md bg-green-600 hover:bg-green-700 text-white">Salin</button>
    </div>
</div>
