<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard WhatsApp Gateway</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans pb-12">

    <div class="max-w-6xl mx-auto p-4 md:p-8 mt-4 space-y-6">

        @include('partials.brand')

        <!-- Navbar Utama -->
        <div class="bg-white rounded-xl shadow-sm px-6 py-4 border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="/devices" class="px-4 py-2 text-sm font-semibold rounded-lg bg-green-600 text-white">Perangkat & Broadcast</a>
                <a href="/contacts" class="px-4 py-2 text-sm font-semibold rounded-lg text-gray-600 hover:bg-gray-100 transition">Database Kontak</a>
                <a href="/templates" class="px-4 py-2 text-sm font-semibold rounded-lg text-gray-600 hover:bg-gray-100 transition">Database Pesan</a>
<a href="/autoreplies" class="px-4 py-2 text-sm font-semibold rounded-lg text-gray-600 hover:bg-gray-100 transition">Auto-Reply & Inbox</a>
                @include('partials.admin-nav')
            </div>
            <div class="flex items-center gap-3">
                <div class="text-right">
                    <p class="text-xs font-bold text-gray-800">{{ Auth::user()->name }}</p>
                    <p class="text-[11px] text-gray-400">{{ Auth::user()->email }}</p>
                    <a href="/password" class="text-[11px] font-semibold text-green-700 hover:underline whitespace-nowrap">Ganti Password</a>
                </div>
                <form action="/logout" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700">Keluar</button>
                </form>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-800 px-4 py-3 rounded-lg text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-800 px-4 py-3 rounded-lg text-sm">{{ session('error') }}</div>
        @endif

        <!-- Bagian 1: Manajemen Perangkat WhatsApp -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-gray-100">
                <div>
                    <h1 class="text-xl md:text-2xl font-bold text-gray-900">Perangkat WhatsApp</h1>
                    <p class="text-xs md:text-sm text-gray-500 mt-1">Kelola koneksi sesi WhatsApp dan antrean broadcast</p>
                </div>
                <button id="btnAddDevice" class="w-full md:w-auto bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 px-5 rounded-lg transition shadow-sm text-sm">
                    + Tambah Perangkat
                </button>
            </div>

            <!-- Area QR Code Dinamis -->
            <div id="qrContainer" class="hidden my-6 p-6 bg-blue-50/70 rounded-xl border border-blue-100 text-center">
                <p id="statusText" class="text-blue-700 font-medium mb-4 animate-pulse text-sm md:text-base">Meminta sesi baru ke server...</p>
                <img id="qrImage" src="" alt="QR Code" class="mx-auto w-56 h-56 md:w-64 md:h-64 hidden rounded-xl shadow-md bg-white p-3">
            </div>

            <!-- Daftar Perangkat -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-5">
                @forelse($devices as $device)
                    <div class="p-4 rounded-lg border border-gray-200 bg-gray-50/50 flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-mono text-gray-500">{{ $device->session_name }}</span>
                                @if($device->status === 'connected')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-green-100 text-green-700">Connected</span>
                                @elseif($device->status === 'connecting')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-700">Connecting</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-700">Disconnected</span>
                                @endif
                            </div>
                            <p class="text-base font-bold text-gray-800">
                                {{ $device->whatsapp_number ? '+' . $device->whatsapp_number : 'Belum tertaut' }}
                            </p>
                        </div>

                        @include('partials.device-api-key')

                        <div class="pt-3 border-t border-gray-200/80 flex flex-wrap items-center gap-2">
                            @if($device->status === 'connected')
                                <form action="/device/{{ $device->id }}/disconnect" method="POST" onsubmit="return confirm('Putuskan koneksi WhatsApp pada sesi ini?');" class="flex-1">
                                    @csrf
                                    <button type="submit" class="w-full px-3 py-1.5 text-xs font-semibold rounded-md bg-amber-100 hover:bg-amber-200 text-amber-800 transition">
                                        Putuskan
                                    </button>
                                </form>
                            @else
                                <button type="button" onclick="reconnectDevice({{ $device->id }}, '{{ $device->session_name }}')" class="flex-1 px-3 py-1.5 text-xs font-semibold rounded-md bg-blue-100 hover:bg-blue-200 text-blue-800 transition">
                                    Hubungkan Kembali
                                </button>
                            @endif

                            <form action="/device/{{ $device->id }}" method="POST" onsubmit="return confirm('Hapus perangkat ini beserta riwayat pesannya?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-md bg-red-100 hover:bg-red-200 text-red-700 transition">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-400 col-span-full">Belum ada perangkat terdaftar.</p>
                @endforelse
            </div>

            @include('partials.api-guide')
        </div>

        <!-- Bagian 2: Form Kirim Pesan & Riwayat -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Form Kirim Satuan & Broadcast (5 Kolom) -->
            <div class="lg:col-span-5 bg-white rounded-xl shadow-sm p-6 border border-gray-100 h-fit">
                <div class="flex border-b border-gray-200 mb-4">
                    <button type="button" id="tabSingleBtn" onclick="switchMessageTab('single')"
                        class="flex-1 pb-2.5 text-sm font-semibold border-b-2 border-blue-600 text-blue-600 transition">
                        Kirim Satuan
                    </button>
                    <button type="button" id="tabBroadcastBtn" onclick="switchMessageTab('broadcast')"
                        class="flex-1 pb-2.5 text-sm font-semibold border-b-2 border-transparent text-gray-500 hover:text-gray-700 transition">
                        Broadcast Massal
                    </button>
                </div>

                <!-- Tab 1: Form Kirim Satuan -->
                <form id="formSingle" action="/message/send" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Pilih Pengirim</label>
                        <select name="device_id" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            @foreach($devices->where('status', 'connected') as $dev)
                                <option value="{{ $dev->id }}">+{{ $dev->whatsapp_number }} ({{ $dev->session_name }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Gunakan Template Tersimpan (Opsional)</label>
                        <select name="template_id" id="singleTemplateSelect" onchange="applyTemplate('single')" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs bg-gray-50">
                            <option value="">-- Ketik Manual / Pilih Template --</option>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Nomor Tujuan</label>
                        <input type="text" name="target_number" placeholder="Contoh: 08123456789" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Mode Gambar & Teks</label>
                        <select name="send_mode" id="singleSendMode" onchange="toggleMediaBox('single')" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs">
                            <option value="text_only">Teks Saja</option>
                            <option value="image_caption">Gambar + Teks Jadi Satu (Caption)</option>
                            <option value="image_and_text_separate">Gambar & Teks Terpisah (2 Pesan)</option>
                            <option value="image_only">Gambar Saja (Tanpa Teks)</option>
                        </select>
                    </div>

                    <div id="singleMediaBox" class="hidden space-y-2">
                        <label class="block text-xs font-medium text-gray-700">Unggah Gambar (atau pakai gambar template)</label>
                        <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="w-full text-xs border border-gray-300 rounded-lg p-1.5">
                        <img id="singleTemplatePreview" src="" alt="Preview" class="hidden w-full h-32 object-cover rounded-lg border border-gray-200">
                    </div>

                    <div id="singleTextBox">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Isi Pesan</label>
                        <textarea name="message" id="singleMessage" rows="4" placeholder="Tulis pesan Anda di sini..." class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></textarea>
                    </div>

                    <div class="pt-1">
                        <label class="flex items-center gap-2 text-xs text-gray-600 cursor-pointer">
                            <input type="checkbox" name="save_template" value="1" onchange="document.getElementById('singleSaveTitle').classList.toggle('hidden', !this.checked)">
                            <span>Simpan pesan ini ke Database Pesan</span>
                        </label>
                        <input type="text" name="template_title" id="singleSaveTitle" placeholder="Judul template..." class="hidden mt-2 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-xs">
                    </div>

                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-4 rounded-lg transition text-sm shadow-sm">
                        Kirim Pesan Sekarang
                    </button>
                </form>

                <!-- Tab 2: Form Broadcast Massal -->
                <form id="formBroadcast" action="/message/broadcast" method="POST" enctype="multipart/form-data" class="hidden space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Pilih Pengirim</label>
                        <select name="device_id" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            @foreach($devices->where('status', 'connected') as $dev)
                                <option value="{{ $dev->id }}">+{{ $dev->whatsapp_number }} ({{ $dev->session_name }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Sumber Daftar Penerima</label>
                        <select name="target_source" id="bcTargetSource" onchange="toggleTargetSource()" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            <option value="group">Pilih dari Kelompok Kontak (Database)</option>
                            <option value="manual">Input Nomor Manual</option>
                        </select>
                    </div>

                    <div id="bcGroupBox">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Pilih Kelompok Kontak</label>
                        <select name="contact_group_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            <option value="all">Semua Kontak ({{ $totalContacts }} kontak)</option>
                            @foreach($groups as $grp)
                                <option value="{{ $grp->id }}">{{ $grp->name }} ({{ $grp->contacts_count }} kontak)</option>
                            @endforeach
                            <option value="none">Kontak Tanpa Kelompok</option>
                        </select>
                    </div>

                    <div id="bcManualBox" class="hidden">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Daftar Nomor Tujuan (1 per baris)</label>
                        <textarea name="targets" rows="3" placeholder="08123456789|Budi&#10;08567891234|Siti" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs font-mono"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Gunakan Template Tersimpan (Opsional)</label>
                        <select name="template_id" id="broadcastTemplateSelect" onchange="applyTemplate('broadcast')" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs bg-gray-50">
                            <option value="">-- Ketik Manual / Pilih Template --</option>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Mode Gambar & Teks</label>
                        <select name="send_mode" id="broadcastSendMode" onchange="toggleMediaBox('broadcast')" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs">
                            <option value="text_only">Teks Saja</option>
                            <option value="image_caption">Gambar + Teks Jadi Satu (Caption)</option>
                            <option value="image_and_text_separate">Gambar & Teks Terpisah (2 Pesan)</option>
                            <option value="image_only">Gambar Saja (Tanpa Teks)</option>
                        </select>
                    </div>

                    <div id="broadcastMediaBox" class="hidden space-y-2">
                        <label class="block text-xs font-medium text-gray-700">Unggah Gambar (atau pakai gambar template)</label>
                        <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="w-full text-xs border border-gray-300 rounded-lg p-1.5">
                        <img id="broadcastTemplatePreview" src="" alt="Preview" class="hidden w-full h-32 object-cover rounded-lg border border-gray-200">
                    </div>

                    <div id="broadcastTextBox">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Isi Pesan (Spintax & Variabel)</label>
                        <textarea name="message" id="broadcastMessage" rows="4"
                            placeholder="{Assalamu'alaikum|Halo} {nama}, terima kasih atas kepercayaan Anda..."
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></textarea>
                        <p class="text-[11px] text-gray-400 mt-1">Variabel: <code class="bg-gray-100 px-1 rounded">{nama}</code>, <code class="bg-gray-100 px-1 rounded">{no_member}</code>, <code class="bg-gray-100 px-1 rounded">{nama_fr}</code>, <code class="bg-gray-100 px-1 rounded">{alamat}</code></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Jeda Min (Detik)</label>
                            <input type="number" name="min_delay" value="5" min="2" max="300" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Jeda Maks (Detik)</label>
                            <input type="number" name="max_delay" value="15" min="2" max="600" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="pt-1">
                        <label class="flex items-center gap-2 text-xs text-gray-600 cursor-pointer">
                            <input type="checkbox" name="save_template" value="1" onchange="document.getElementById('broadcastSaveTitle').classList.toggle('hidden', !this.checked)">
                            <span>Simpan pesan ini ke Database Pesan</span>
                        </label>
                        <input type="text" name="template_title" id="broadcastSaveTitle" placeholder="Judul template..." class="hidden mt-2 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-xs">
                    </div>

                    <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 px-4 rounded-lg transition text-sm shadow-sm">
                        Mulai Antrean Broadcast
                    </button>
                </form>
            </div>

            <!-- Riwayat & Antrean Pesan (7 Kolom) -->
            <div class="lg:col-span-7 bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-gray-800">Riwayat & Antrean Pesan</h2>
                    <span id="outboxLive" class="text-xs text-gray-400">Diperbarui otomatis</span>
                </div>
                <form id="outboxFilter" class="flex flex-wrap items-end gap-2 mb-4 text-xs">
                    <label class="text-gray-700">Status
                        <select name="status" class="block mt-1 rounded-lg border border-gray-300 px-2 py-1.5">
                            <option value="">Semua</option>
                            <option value="sent">Terkirim</option>
                            <option value="failed">Gagal</option>
                            <option value="pending">Antrean</option>
                        </select>
                    </label>
                    <label class="text-gray-700">Dari Tanggal
                        <input type="date" name="date_from" class="block mt-1 rounded-lg border border-gray-300 px-2 py-1.5">
                    </label>
                    <label class="text-gray-700">Sampai Tanggal
                        <input type="date" name="date_to" class="block mt-1 rounded-lg border border-gray-300 px-2 py-1.5">
                    </label>
                    <button type="reset" class="px-3 py-1.5 font-semibold rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700">Reset</button>
                </form>
                <p id="outboxNotice" role="status" class="hidden mb-3 px-3 py-2 rounded-lg text-xs"></p>
                <div id="outboxBody">@include('partials.outbox')</div>
            </div>

        </div>
    </div>

    <script>
        const savedTemplates = @json($templates);
        const assetBaseUrl = "{{ asset('') }}";

        document.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-toggle-key], [data-copy-key]');
            if (!button) return;

            const input = button.parentElement.querySelector('[data-api-key]');
            if (button.matches('[data-toggle-key]')) {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.textContent = show ? 'Tutup' : 'Lihat';
                return;
            }

            try {
                await navigator.clipboard.writeText(input.value);
                button.textContent = 'Tersalin';
                setTimeout(() => button.textContent = 'Salin', 1500);
            } catch (error) {
                // Browser menolak akses clipboard, jadi key ditampilkan agar bisa disalin manual
                input.type = 'text';
                input.select();
            }
        });

        function switchMessageTab(tab) {
            const isSingle = tab === 'single';
            document.getElementById('formSingle').classList.toggle('hidden', !isSingle);
            document.getElementById('formBroadcast').classList.toggle('hidden', isSingle);

            document.getElementById('tabSingleBtn').className = isSingle
                ? 'flex-1 pb-2.5 text-sm font-semibold border-b-2 border-blue-600 text-blue-600 transition'
                : 'flex-1 pb-2.5 text-sm font-semibold border-b-2 border-transparent text-gray-500 hover:text-gray-700 transition';

            document.getElementById('tabBroadcastBtn').className = !isSingle
                ? 'flex-1 pb-2.5 text-sm font-semibold border-b-2 border-green-600 text-green-600 transition'
                : 'flex-1 pb-2.5 text-sm font-semibold border-b-2 border-transparent text-gray-500 hover:text-gray-700 transition';
        }

        function toggleTargetSource() {
            const source = document.getElementById('bcTargetSource').value;
            document.getElementById('bcGroupBox').classList.toggle('hidden', source !== 'group');
            document.getElementById('bcManualBox').classList.toggle('hidden', source !== 'manual');
        }

        function toggleMediaBox(prefix) {
            const mode = document.getElementById(prefix + 'SendMode').value;
            document.getElementById(prefix + 'MediaBox').classList.toggle('hidden', mode === 'text_only');
            document.getElementById(prefix + 'TextBox').classList.toggle('hidden', mode === 'image_only');
        }

        function applyTemplate(prefix) {
            const selectEl = document.getElementById(prefix + 'TemplateSelect');
            const tplId = parseInt(selectEl.value);
            const tpl = savedTemplates.find(t => t.id === tplId);

            const modeEl = document.getElementById(prefix + 'SendMode');
            const msgEl = document.getElementById(prefix + 'Message');
            const previewEl = document.getElementById(prefix + 'TemplatePreview');

            if (!tpl) {
                previewEl.classList.add('hidden');
                previewEl.src = '';
                return;
            }

            modeEl.value = tpl.send_mode || 'text_only';
            msgEl.value = tpl.message || '';
            toggleMediaBox(prefix);

            if (tpl.image_path) {
                previewEl.src = assetBaseUrl + tpl.image_path;
                previewEl.classList.remove('hidden');
            } else {
                previewEl.classList.add('hidden');
                previewEl.src = '';
            }
        }

        // Riwayat & Antrean Pesan: filter, halaman, aksi, dan pembaruan otomatis
        const outboxBody = document.getElementById('outboxBody');
        const outboxFilter = document.getElementById('outboxFilter');
        const outboxNotice = document.getElementById('outboxNotice');
        const outboxLive = document.getElementById('outboxLive');
        let outboxPage = 1;
        let outboxRequest = 0;
        let outboxHtml = '';

        const outboxParams = () => new URLSearchParams(
            [...new FormData(outboxFilter)].filter(([, value]) => value !== '')
        );

        async function loadOutbox() {
            const requestId = ++outboxRequest;
            const params = outboxParams();
            params.set('page', outboxPage);

            try {
                const res = await fetch(`/outbox?${params}`, { headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok || res.redirected) throw new Error(`HTTP ${res.status}`);
                const html = await res.text();
                if (requestId !== outboxRequest) return; // Sudah ada permintaan yang lebih baru
                if (html !== outboxHtml) {
                    outboxBody.innerHTML = html;
                    outboxHtml = html;
                }
                outboxLive.textContent = 'Diperbarui otomatis';
            } catch (error) {
                if (requestId === outboxRequest) outboxLive.textContent = 'Gagal memperbarui, muat ulang halaman';
            }
        }

        function showOutboxNotice(ok, message) {
            outboxNotice.textContent = message;
            outboxNotice.className = `mb-3 px-3 py-2 rounded-lg text-xs ${ok ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`;
        }

        async function runOutboxAction(btn) {
            const { outboxAction, id, count, status } = btn.dataset;
            const isFiltered = outboxParams().size > 0;
            const actions = {
                'retry': { method: 'POST', url: `/outbox/${id}/retry` },
                'retry-failed': {
                    method: 'POST', url: `/outbox/retry-failed?${outboxParams()}`,
                    confirm: `Kirim ulang ${count} pesan gagal? Pesan dikirim bertahap dengan jeda acak.`
                },
                'delete': {
                    method: 'DELETE', url: `/outbox/${id}`,
                    confirm: ['sent', 'failed'].includes(status) ? 'Hapus pesan ini dari riwayat?' : 'Batalkan pengiriman pesan ini?'
                },
                'clear': {
                    method: 'DELETE', url: `/outbox?${outboxParams()}`,
                    confirm: `Hapus permanen ${isFiltered ? 'riwayat yang sesuai filter saat ini' : 'SEMUA riwayat pesan'}? Pesan yang masih antre tidak ikut dihapus.`
                }
            };
            const action = actions[outboxAction];
            if (action.confirm && !confirm(action.confirm)) return;

            btn.disabled = true;
            try {
                const res = await fetch(action.url, {
                    method: action.method,
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const data = await res.json();
                showOutboxNotice(res.ok && data.status, data.message);
            } catch (error) {
                showOutboxNotice(false, 'Terjadi kesalahan koneksi ke server.');
            }
            btn.disabled = false;
            loadOutbox();
        }

        outboxBody.addEventListener('click', (event) => {
            const pageBtn = event.target.closest('[data-outbox-page]');
            const actionBtn = event.target.closest('[data-outbox-action]');
            if (pageBtn) {
                outboxPage = Number(pageBtn.dataset.outboxPage);
                loadOutbox();
            } else if (actionBtn) {
                runOutboxAction(actionBtn);
            }
        });

        outboxFilter.addEventListener('submit', (event) => event.preventDefault());
        outboxFilter.addEventListener('change', () => { outboxPage = 1; loadOutbox(); });
        // Nilai form baru kosong setelah event reset selesai
        outboxFilter.addEventListener('reset', () => setTimeout(() => { outboxPage = 1; loadOutbox(); }));

        setInterval(() => { if (!document.hidden) loadOutbox(); }, 4000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) loadOutbox(); });

        // Script Koneksi QR Perangkat
        const btnAddDevice = document.getElementById('btnAddDevice');
        const qrContainer = document.getElementById('qrContainer');
        const statusText = document.getElementById('statusText');
        const qrImage = document.getElementById('qrImage');
        let pollingInterval;

        btnAddDevice.addEventListener('click', async () => {
            btnAddDevice.disabled = true;
            btnAddDevice.classList.add('opacity-50', 'cursor-not-allowed');
            qrContainer.classList.remove('hidden');
            statusText.textContent = "Meminta sesi baru ke server...";
            statusText.className = "text-blue-600 font-medium mb-4 animate-pulse text-sm md:text-base";
            qrImage.classList.add('hidden');

            try {
                const response = await fetch('/device/add', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const data = await response.json();

                if (data.status) {
                    statusText.textContent = "Menyiapkan QR Code, mohon tunggu...";
                    startPollingQR(data.session_name);
                } else {
                    statusText.textContent = "Gagal: " + data.message;
                    btnAddDevice.disabled = false;
                }
            } catch (error) {
                statusText.textContent = "Terjadi kesalahan koneksi.";
                btnAddDevice.disabled = false;
            }
        });

        async function reconnectDevice(deviceId, sessionName) {
            qrContainer.classList.remove('hidden');
            qrContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
            statusText.textContent = `Menghubungkan kembali ${sessionName}...`;
            statusText.className = "text-blue-600 font-medium mb-4 animate-pulse text-sm md:text-base";
            qrImage.classList.add('hidden');

            try {
                const response = await fetch(`/device/${deviceId}/reconnect`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const data = await response.json();

                if (data.status) {
                    statusText.textContent = "Menyiapkan QR Code, mohon tunggu...";
                    startPollingQR(data.session_name);
                } else {
                    statusText.textContent = "Gagal: " + data.message;
                }
            } catch (error) {
                statusText.textContent = "Terjadi kesalahan koneksi ke server.";
            }
        }

        function startPollingQR(sessionName) {
            if (pollingInterval) clearInterval(pollingInterval);

            pollingInterval = setInterval(async () => {
                try {
                    const statusRes = await fetch(`/device/status/${sessionName}`);
                    const statusData = await statusRes.json();

                    if (statusData.status === 'connected') {
                        clearInterval(pollingInterval);
                        statusText.textContent = "Berhasil terhubung! Memuat ulang halaman...";
                        setTimeout(() => window.location.reload(), 1000);
                        return;
                    }

                    const res = await fetch(`/device/qr/${sessionName}`);
                    const result = await res.json();

                    if (result.status === true && result.qr_code) {
                        qrImage.src = result.qr_code;
                        qrImage.classList.remove('hidden');
                        statusText.textContent = "QR Code siap dipindai!";
                        statusText.classList.remove('animate-pulse', 'text-blue-600');
                        statusText.class.add('text-green-600');
                    }
                } catch (error) {
                    console.error("Polling error:", error);
                }
            }, 2500);
        }
    </script>

</body>
</html>