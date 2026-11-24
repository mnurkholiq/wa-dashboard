<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Gateway Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans pb-12">

    <div class="max-w-5xl mx-auto p-4 md:p-8 mt-4 md:mt-8 space-y-6">

        <!-- Navbar Utama -->
        <div class="bg-white rounded-xl shadow-sm px-6 py-4 border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="/devices" class="px-4 py-2 text-sm font-semibold rounded-lg bg-green-600 text-white">Perangkat & Broadcast</a>
                <a href="/contacts" class="px-4 py-2 text-sm font-semibold rounded-lg text-gray-600 hover:bg-gray-100 transition">Database Kontak</a>
            </div>
            <div class="flex items-center gap-3">
                <div class="text-right">
                    <p class="text-xs font-bold text-gray-800">{{ Auth::user()->name }}</p>
                    <p class="text-[11px] text-gray-400">{{ Auth::user()->email }}</p>
                </div>
                <form action="/logout" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700">Keluar</button>
                </form>
            </div>
        </div>

        <!-- Panel Kunci REST API Pribadi -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1 flex-1">
                <h2 class="text-sm font-bold text-gray-800">REST API Key Anda</h2>
                <p class="text-xs text-gray-500">Gunakan header <code class="bg-gray-100 px-1.5 py-0.5 rounded text-gray-700">X-API-KEY</code> untuk mengirim pesan dari aplikasi lain.</p>
                <div class="pt-1 flex items-center gap-2">
                    <input type="text" id="apiKeyInput" readonly value="{{ Auth::user()->api_key }}"
                        class="w-full max-w-md bg-gray-50 border border-gray-200 rounded-lg px-3 py-1.5 text-xs font-mono text-gray-700">
                    <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('apiKeyInput').value); alert('API Key berhasil disalin!');"
                        class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-gray-800 hover:bg-gray-900 text-white transition shrink-0">
                        Salin
                    </button>
                </div>
            </div>
            <form action="/api-key/regenerate" method="POST" onsubmit="return confirm('Buat ulang API Key? Kunci lama akan langsung tidak berlaku.');">
                @csrf
                <button type="submit" class="w-full md:w-auto px-4 py-2 text-xs font-semibold rounded-lg border border-gray-300 hover:bg-gray-50 text-gray-700 transition">
                    Generate Ulang Key
                </button>
            </form>
        </div>
        
        <!-- Notifikasi Flash Message -->
        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-800 px-4 py-3 rounded-lg text-sm">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-800 px-4 py-3 rounded-lg text-sm">
                {{ session('error') }}
            </div>
        @endif

        <!-- Bagian 1: Manajemen Perangkat -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-xl md:text-2xl font-bold text-gray-800">Perangkat WhatsApp</h1>
                    <p class="text-gray-500 text-sm">Kelola nomor pengirim dan tautkan perangkat baru.</p>
                </div>
                <button id="btnAddDevice" class="w-full md:w-auto bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 px-5 rounded-lg transition flex items-center justify-center gap-2 shadow-sm">
                    <span>+ Tambah WhatsApp Baru</span>
                </button>
            </div>

            <!-- Area QR Code -->
            <div id="qrContainer" class="hidden mb-6 flex flex-col items-center justify-center p-6 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                <p id="statusText" class="text-blue-600 font-medium mb-4 animate-pulse text-sm md:text-base">Menghubungkan ke server...</p>
                <div class="bg-white p-2 rounded-lg shadow-sm border border-gray-200">
                    <img id="qrImage" src="" alt="QR Code WhatsApp" class="hidden w-56 h-56 md:w-64 md:h-64 object-contain">
                </div>
                <p class="text-xs text-gray-400 mt-4 text-center">Buka WhatsApp di HP > Perangkat Tertaut > Tautkan Perangkat</p>
            </div>

            <!-- Daftar Perangkat (Responsif Grid Card) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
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

                        <!-- Tombol Aksi Perangkat -->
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
        </div>

        <!-- Bagian 2: Form Kirim Pesan & Riwayat Outbox -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Form Kirim Pesan & Broadcast (5 Kolom di Desktop) -->
            <div class="lg:col-span-5 bg-white rounded-xl shadow-sm p-6 border border-gray-100 h-fit">
                <!-- Navigasi Tab -->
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
                <form id="formSingle" action="/message/send" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Pengirim</label>
                        <select name="device_id" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                            @foreach($devices->where('status', 'connected') as $dev)
                                <option value="{{ $dev->id }}">+{{ $dev->whatsapp_number }} ({{ $dev->session_name }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nomor Tujuan</label>
                        <input type="text" name="target_number" placeholder="Contoh: 08123456789" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Isi Pesan</label>
                        <textarea name="message" rows="4" placeholder="Tulis pesan Anda di sini..." required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
                    </div>

                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-4 rounded-lg transition text-sm shadow-sm">
                        Kirim Pesan Sekarang
                    </button>
                </form>

                <!-- Tab 2: Form Broadcast Massal -->
                <form id="formBroadcast" action="/message/broadcast" method="POST" class="hidden space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Pengirim</label>
                        <select name="device_id" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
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
                        <label class="block text-sm font-medium text-gray-700 mb-1">Template Pesan (Mendukung Spintax)</label>
                        <textarea name="message" rows="4" required
                            placeholder="{Halo|Hai|Selamat pagi} {nama}, informasi tagihan bulan ini sudah tersedia."
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
                        <p class="text-[11px] text-gray-400 mt-1">Format <code class="bg-gray-100 px-1 rounded">{kata1|kata2}</code> akan diacak otomatis tiap penerima.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Jeda Min (Detik)</label>
                            <input type="number" name="min_delay" value="5" min="2" max="300" required
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Jeda Maks (Detik)</label>
                            <input type="number" name="max_delay" value="15" min="2" max="600" required
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 px-4 rounded-lg transition text-sm shadow-sm">
                        Mulai Antrean Broadcast
                    </button>
                </form>
            </div>

            <!-- Riwayat Outbox (7 Kolom di Desktop) -->
            <div class="lg:col-span-7 bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                <h2 class="text-lg font-bold text-gray-800 mb-4">Riwayat Pesan Terakhir</h2>
                <div class="space-y-3">
                    @forelse($messages as $msg)
                        <div class="p-3.5 rounded-lg border border-gray-100 bg-gray-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-sm text-gray-800">{{ $msg->target_number }}</span>
                                    <span class="text-xs text-gray-400">via {{ $msg->device->session_name ?? '-' }}</span>
                                </div>
                                <p class="text-xs text-gray-600 line-clamp-2">{{ $msg->message }}</p>
                                @if($msg->error_log)
                                    <p class="text-xs text-red-500">{{ $msg->error_log }}</p>
                                @endif
                            </div>
                            <div class="shrink-0">
                                @if($msg->status === 'sent')
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-md bg-green-100 text-green-700">Terkirim</span>
                                @elseif($msg->status === 'failed')
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-md bg-red-100 text-red-700">Gagal</span>
                                @else
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-md bg-yellow-100 text-yellow-700">Pending</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400">Belum ada riwayat pesan.</p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

    <script>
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
                        statusText.classList.add('text-green-600');
                    }
                } catch (error) {
                    console.error("Polling error:", error);
                }
            }, 2500);
        }

        function switchMessageTab(tab) {
            const formSingle = document.getElementById('formSingle');
            const formBroadcast = document.getElementById('formBroadcast');
            const tabSingleBtn = document.getElementById('tabSingleBtn');
            const tabBroadcastBtn = document.getElementById('tabBroadcastBtn');

            if (tab === 'single') {
                formSingle.classList.remove('hidden');
                formBroadcast.classList.add('hidden');
                tabSingleBtn.className = "flex-1 pb-2.5 text-sm font-semibold border-b-2 border-blue-600 text-blue-600 transition";
                tabBroadcastBtn.className = "flex-1 pb-2.5 text-sm font-semibold border-b-2 border-transparent text-gray-500 hover:text-gray-700 transition";
            } else {
                formSingle.classList.add('hidden');
                formBroadcast.classList.remove('hidden');
                tabBroadcastBtn.className = "flex-1 pb-2.5 text-sm font-semibold border-b-2 border-green-600 text-green-600 transition";
                tabSingleBtn.className = "flex-1 pb-2.5 text-sm font-semibold border-b-2 border-transparent text-gray-500 hover:text-gray-700 transition";
            }
        }

        // Otomatis muat ulang halaman setiap 5 detik jika masih ada pesan berstatus Pending
        const hasPendingMessages = @json($messages->contains('status', 'pending'));
        if (hasPendingMessages) {
            setTimeout(() => {
                window.location.reload();
            }, 5000);
        }

        function toggleTargetSource() {
            const source = document.getElementById('bcTargetSource').value;
            document.getElementById('bcGroupBox').classList.toggle('hidden', source !== 'group');
            document.getElementById('bcManualBox').classList.toggle('hidden', source !== 'manual');
        }
    </script>
</body>
</html>