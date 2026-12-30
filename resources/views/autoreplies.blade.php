<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auto-Reply & Inbox - WhatsApp Gateway</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans pb-12">
    <div class="max-w-6xl mx-auto p-4 md:p-8 mt-4 space-y-6">

        @include('partials.brand')

        <!-- Navbar -->
        <div class="bg-white rounded-xl shadow-sm px-6 py-4 border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="/devices" class="px-4 py-2 text-sm font-semibold rounded-lg text-gray-600 hover:bg-gray-100">Perangkat & Broadcast</a>
                <a href="/contacts" class="px-4 py-2 text-sm font-semibold rounded-lg text-gray-600 hover:bg-gray-100">Database Kontak</a>
                <a href="/templates" class="px-4 py-2 text-sm font-semibold rounded-lg text-gray-600 hover:bg-gray-100">Database Pesan</a>
                <a href="/autoreplies" class="px-4 py-2 text-sm font-semibold rounded-lg bg-green-600 text-white">Auto-Reply & Inbox</a>
                @include('partials.admin-nav')
            </div>
            <div class="flex items-center gap-3">
                <div class="md:text-right">
                    <p class="text-xs font-medium text-gray-600">{{ Auth::user()->name }}</p>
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
        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-800 px-4 py-3 rounded-lg text-sm">{{ $errors->first() }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 space-y-6">
                <!-- Form Aturan -->
                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <h2 id="ruleFormTitle" class="text-base font-bold text-gray-800 mb-3">Buat Aturan Auto-Reply</h2>
                    <form id="ruleForm" action="/autoreplies" method="POST" class="space-y-3">
                        @csrf
                        <input type="hidden" name="_method" id="ruleMethod" value="POST">
                        <div>
                            <label for="ruleDevice" class="block text-xs font-medium text-gray-700 mb-1">Perangkat</label>
                            <select name="device_id" id="ruleDevice" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                <option value="">Semua Perangkat</option>
                                @foreach($devices as $device)
                                    <option value="{{ $device->id }}">{{ $device->whatsapp_number ? '+' . $device->whatsapp_number : $device->session_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="ruleMatchType" class="block text-xs font-medium text-gray-700 mb-1">Jenis Pencocokan</label>
                            <select name="match_type" id="ruleMatchType" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                <option value="exact">Sama Persis</option>
                                <option value="contains" selected>Mengandung Kata</option>
                                <option value="default">Default (jika tidak ada yang cocok)</option>
                            </select>
                        </div>
                        <div id="ruleKeywordBox">
                            <label for="ruleKeyword" class="block text-xs font-medium text-gray-700 mb-1">Kata Kunci *</label>
                            <input type="text" name="keyword" id="ruleKeyword" maxlength="255" placeholder="mis: rekening"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="ruleReply" class="block text-xs font-medium text-gray-700 mb-1">Isi Balasan * (Variabel: {nama}, {nomor}, Spintax: {Halo|Hai})</label>
                            <textarea name="reply_message" id="ruleReply" rows="5" required maxlength="10000"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs font-mono"></textarea>
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="flex-1 bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 px-4 rounded-lg text-xs transition">Simpan Aturan</button>
                            <button type="button" id="ruleCancel" class="hidden px-4 py-2.5 rounded-lg text-xs font-semibold bg-gray-100 hover:bg-gray-200 text-gray-700">Batal</button>
                        </div>
                    </form>
                </div>

                <!-- Webhook -->
                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <h2 class="text-base font-bold text-gray-800 mb-1">Webhook Eksternal</h2>
                    <p class="text-xs text-gray-500 mb-3">Pesan masuk diteruskan sebagai JSON (POST) dengan header X-API-KEY milik Anda. Kosongkan untuk menonaktifkan.</p>
                    <form action="/webhook-url" method="POST" class="space-y-3">
                        @csrf
                        <input type="url" name="webhook_url" aria-label="Webhook URL" maxlength="500" value="{{ Auth::user()->webhook_url }}" placeholder="https://aplikasi-anda.com/webhook"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <button type="submit" class="w-full bg-gray-800 hover:bg-gray-900 text-white font-semibold py-2.5 px-4 rounded-lg text-xs transition">Simpan Webhook</button>
                    </form>
                </div>
            </div>

            <!-- Daftar Aturan -->
            <div class="lg:col-span-7">
                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <h2 class="text-base font-bold text-gray-800 mb-4">Daftar Aturan ({{ $rules->count() }})</h2>
                    <div class="space-y-3 max-h-[600px] overflow-y-auto pr-1">
                        @forelse($rules as $rule)
                            <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/50 space-y-2 {{ $rule->is_active ? '' : 'opacity-60' }}">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-100 text-blue-800">{{ ['exact' => 'Sama Persis', 'contains' => 'Mengandung', 'default' => 'Default'][$rule->match_type] }}</span>
                                        @if($rule->keyword !== null)
                                            <span class="font-bold text-sm text-gray-800 break-all">{{ $rule->keyword }}</span>
                                        @endif
                                        <span class="text-[11px] text-gray-500">{{ $rule->device ? ($rule->device->whatsapp_number ? '+' . $rule->device->whatsapp_number : $rule->device->session_name) : 'Semua Perangkat' }}</span>
                                    </div>
                                    <div class="flex items-center gap-3 text-xs shrink-0">
                                        <button type="button" class="text-blue-600 hover:underline" data-edit-rule="{{ json_encode($rule->only(['id', 'device_id', 'match_type', 'keyword', 'reply_message'])) }}">Ubah</button>
                                        <form action="/autoreplies/{{ $rule->id }}/toggle" method="POST">
                                            @csrf
                                            <button type="submit" class="text-gray-600 hover:underline">{{ $rule->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                        <form action="/autoreplies/{{ $rule->id }}" method="POST" onsubmit="return confirm('Hapus aturan ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-500 hover:underline">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                                <p class="text-xs text-gray-600 whitespace-pre-line break-words bg-white p-2.5 rounded-lg border border-gray-200">{{ $rule->reply_message }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400 text-center py-8">Belum ada aturan auto-reply.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Inbox -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <div class="flex items-center justify-between gap-4 mb-4">
                <div>
                    <h2 class="text-base font-bold text-gray-800">Kotak Masuk</h2>
                    <p id="inboxStatus" class="text-xs text-gray-500">50 pesan terbaru, diperbarui otomatis setiap 8 detik</p>
                </div>
                <form action="/inbox/clear" method="POST" onsubmit="return confirm('Hapus semua riwayat pesan masuk?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs text-red-500 hover:underline">Bersihkan Inbox</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left min-w-[760px]">
                    <thead class="text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="py-2 pr-3 font-medium">Waktu</th>
                            <th class="py-2 pr-3 font-medium">Pengirim</th>
                            <th class="py-2 pr-3 font-medium">Pesan</th>
                            <th class="py-2 pr-3 font-medium">Balasan</th>
                            <th class="py-2 pr-3 font-medium">Webhook</th>
                            <th class="py-2 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody id="inboxBody">@include('partials.inbox')</tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Balas Manual -->
    <div id="replyModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-xl shadow-lg p-6 w-full max-w-md" role="dialog" aria-modal="true" aria-labelledby="replyTitle">
            <h3 id="replyTitle" class="text-base font-bold text-gray-800 mb-2"></h3>
            <p id="replyOriginal" class="text-xs text-gray-600 whitespace-pre-line break-words bg-gray-50 border border-gray-200 rounded-lg p-2.5 mb-3 max-h-32 overflow-y-auto"></p>
            <form id="replyForm" method="POST" class="space-y-3">
                @csrf
                <textarea name="reply_message" id="replyText" rows="4" required maxlength="10000" aria-label="Isi balasan" placeholder="Tulis balasan..."
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" id="replyCancel" class="px-4 py-2 text-xs font-semibold rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700">Batal</button>
                    <button type="submit" id="replySubmit" class="px-4 py-2 text-xs font-semibold rounded-lg bg-green-600 hover:bg-green-700 text-white">Kirim Balasan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const $ = (id) => document.getElementById(id);

        // Form aturan: mode buat dan ubah
        function syncKeyword() {
            const isDefault = $('ruleMatchType').value === 'default';
            $('ruleKeywordBox').classList.toggle('hidden', isDefault);
            $('ruleKeyword').required = !isDefault;
        }

        function setRuleForm(rule) {
            $('ruleForm').action = rule ? `/autoreplies/${rule.id}` : '/autoreplies';
            $('ruleMethod').value = rule ? 'PUT' : 'POST';
            $('ruleFormTitle').textContent = rule ? 'Ubah Aturan Auto-Reply' : 'Buat Aturan Auto-Reply';
            $('ruleDevice').value = rule?.device_id ?? '';
            $('ruleMatchType').value = rule?.match_type ?? 'contains';
            $('ruleKeyword').value = rule?.keyword ?? '';
            $('ruleReply').value = rule?.reply_message ?? '';
            $('ruleCancel').classList.toggle('hidden', !rule);
            syncKeyword();
        }

        $('ruleMatchType').addEventListener('change', syncKeyword);
        $('ruleCancel').addEventListener('click', () => setRuleForm(null));
        document.querySelectorAll('[data-edit-rule]').forEach((btn) => {
            btn.addEventListener('click', () => {
                setRuleForm(JSON.parse(btn.dataset.editRule));
                $('ruleForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });

        // Modal balas manual
        const closeReply = () => $('replyModal').classList.add('hidden');
        $('inboxBody').addEventListener('click', (e) => {
            const btn = e.target.closest('[data-reply-id]');
            if (!btn) return;
            $('replyForm').action = `/inbox/${btn.dataset.replyId}/reply`;
            $('replyTitle').textContent = `Balas ${btn.dataset.replyName}`;
            $('replyOriginal').textContent = btn.dataset.replyText || '(tanpa teks)';
            $('replyText').value = '';
            $('replyModal').classList.remove('hidden');
            $('replyText').focus();
        });
        $('replyCancel').addEventListener('click', closeReply);
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeReply(); });
        $('replyForm').addEventListener('submit', () => { $('replySubmit').disabled = true; });

        // Muat ulang kotak masuk setiap 8 detik
        setInterval(async () => {
            if (document.hidden) return;
            try {
                const res = await fetch('/inbox/latest', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (res.redirected || !res.ok) throw new Error();
                $('inboxBody').innerHTML = await res.text();
                $('inboxStatus').textContent = '50 pesan terbaru, diperbarui otomatis setiap 8 detik';
            } catch (e) {
                $('inboxStatus').textContent = 'Gagal memperbarui kotak masuk. Muat ulang halaman jika berlanjut.';
            }
        }, 8000);
    </script>
</body>
</html>
