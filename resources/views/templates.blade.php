<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Template Pesan - WhatsApp Gateway</title>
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
                <a href="/templates" class="px-4 py-2 text-sm font-semibold rounded-lg bg-green-600 text-white">Database Pesan</a>
<a href="/autoreplies" class="px-4 py-2 text-sm font-semibold rounded-lg text-gray-600 hover:bg-gray-100 transition">Auto-Reply & Inbox</a>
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
            <!-- Form Tambah Template -->
            <div class="lg:col-span-5">
                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <h2 id="templateFormTitle" class="text-base font-bold text-gray-800 mb-3">Buat Template Pesan Baru</h2>
                    <form id="templateForm" action="/templates" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <input type="hidden" name="_method" id="templateMethod" value="POST">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Judul Template *</label>
                            <input type="text" name="title" required placeholder="mis: Campaign Surga Desa"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Mode Pengiriman</label>
                            <select name="send_mode" id="templateSendMode" onchange="toggleTemplateMedia()" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                <option value="text_only">Teks Saja</option>
                                <option value="image_caption">Gambar + Teks Jadi Satu (Caption)</option>
                                <option value="image_and_text_separate">Gambar & Teks Terpisah (2 Pesan)</option>
                                <option value="image_only">Gambar Saja (Tanpa Teks)</option>
                            </select>
                        </div>

                        <div id="templateMediaBox" class="hidden">
                            <label class="block text-xs font-medium text-gray-700 mb-1">Unggah Gambar Flyer / Foto (.jpg, .png)</label>
                            <input type="file" name="image" accept="image/*"
                                class="w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-green-50 file:text-green-700">
                            <div id="templateCurrentImage" class="hidden mt-2">
                                <p class="text-[11px] text-gray-500 mb-1">Gambar saat ini (tetap dipakai jika tidak mengunggah gambar baru)</p>
                                <img src="" alt="Gambar template saat ini" class="w-24 h-24 object-cover rounded-lg border">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Isi Pesan (Variabel: {nama}, {no_member}, {nama_fr}, {alamat})</label>
                            <textarea name="message" rows="5" placeholder="Tulis pesan Anda di sini..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs font-mono"></textarea>
                        </div>

                        <div class="flex gap-2">
                            <button type="submit" id="templateSubmit" class="flex-1 bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 px-4 rounded-lg text-xs transition">
                                Simpan Template ke Database
                            </button>
                            <button type="button" id="templateCancel" class="hidden px-4 py-2.5 rounded-lg text-xs font-semibold bg-gray-100 hover:bg-gray-200 text-gray-700">Batal</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Daftar Template Tersimpan -->
            <div class="lg:col-span-7">
                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <h2 class="text-base font-bold text-gray-800 mb-4">Daftar Template Tersimpan ({{ $templates->count() }})</h2>
                    <div class="space-y-4 max-h-[600px] overflow-y-auto pr-1">
                        @forelse($templates as $tpl)
                            <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/50 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-sm text-gray-800">{{ $tpl->title }}</span>
                                    <div class="flex items-center gap-3 shrink-0">
                                        <button type="button" data-edit-template="{{ json_encode($tpl->only(['id', 'title', 'send_mode', 'message']) + ['image_url' => $tpl->image_path ? asset($tpl->image_path) : null]) }}" class="text-xs text-blue-600 hover:underline">Edit</button>
                                        <form action="/templates/{{ $tpl->id }}" method="POST" onsubmit="return confirm('Hapus template ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-red-500 hover:underline">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-100 text-blue-800">
                                        @if($tpl->send_mode === 'text_only') Teks Saja
                                        @elseif($tpl->send_mode === 'image_caption') Gambar + Teks (Caption)
                                        @elseif($tpl->send_mode === 'image_and_text_separate') Gambar & Teks Terpisah
                                        @else Gambar Saja @endif
                                    </span>
                                </div>
                                @if($tpl->image_path)
                                    <img src="{{ asset($tpl->image_path) }}" alt="Preview" class="w-24 h-24 object-cover rounded-lg border">
                                @endif
                                <p class="text-xs text-gray-600 whitespace-pre-line bg-white p-2.5 rounded-lg border border-gray-200">{{ $tpl->message }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400 text-center py-8">Belum ada template pesan tersimpan.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleTemplateMedia() {
            const mode = document.getElementById('templateSendMode').value;
            document.getElementById('templateMediaBox').classList.toggle('hidden', mode === 'text_only');
        }

        // Form template: mode buat (tpl = null) dan mode edit
        const templateForm = document.getElementById('templateForm');

        function setTemplateForm(tpl) {
            templateForm.reset();
            templateForm.action = tpl ? '/templates/' + tpl.id : '/templates';
            document.getElementById('templateMethod').value = tpl ? 'PUT' : 'POST';
            document.getElementById('templateFormTitle').textContent = tpl ? 'Edit Template Pesan' : 'Buat Template Pesan Baru';
            document.getElementById('templateSubmit').textContent = tpl ? 'Simpan Perubahan' : 'Simpan Template ke Database';
            document.getElementById('templateCancel').classList.toggle('hidden', !tpl);

            templateForm.elements.title.value = tpl?.title ?? '';
            templateForm.elements.send_mode.value = tpl?.send_mode ?? 'text_only';
            templateForm.elements.message.value = tpl?.message ?? '';

            const currentImage = document.getElementById('templateCurrentImage');
            currentImage.classList.toggle('hidden', !tpl?.image_url);
            currentImage.querySelector('img').src = tpl?.image_url ?? '';
            toggleTemplateMedia();
        }

        document.querySelectorAll('[data-edit-template]').forEach((btn) => {
            btn.addEventListener('click', () => {
                setTemplateForm(JSON.parse(btn.dataset.editTemplate));
                templateForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });
        document.getElementById('templateCancel').addEventListener('click', () => setTemplateForm(null));
    </script>
</body>
</html>