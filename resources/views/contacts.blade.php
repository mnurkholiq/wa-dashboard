<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Kontak - WhatsApp Gateway</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans pb-12">

    <div class="max-w-6xl mx-auto p-4 md:p-8 mt-4 space-y-6">

        @include('partials.brand')

        <!-- Navbar Utama -->
        <div class="bg-white rounded-xl shadow-sm px-6 py-4 border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="/devices" class="px-4 py-2 text-sm font-semibold rounded-lg text-gray-600 hover:bg-gray-100 transition">Perangkat & Broadcast</a>
                <a href="/contacts" class="px-4 py-2 text-sm font-semibold rounded-lg bg-green-600 text-white">Database Kontak</a>
                <a href="/templates" class="px-4 py-2 text-sm font-semibold rounded-lg text-gray-600 hover:bg-gray-100 transition">Database Pesan</a>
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

            <!-- Kolom Kiri: Buat Kelompok & Import Excel -->
            <div class="lg:col-span-4 space-y-6">

                <!-- Buat Kelompok Kontak Sendiri -->
                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <h2 class="text-base font-bold text-gray-800 mb-3">Kelompok Kontak (Grup)</h2>
                    <form action="/contacts/groups" method="POST" class="space-y-2.5 mb-4">
                        @csrf
                        <input type="text" name="name" required placeholder="Nama Grup (mis: Donatur Madiun)"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                        <input type="text" name="description" placeholder="Keterangan singkat (opsional)"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                        <button type="submit" class="w-full bg-gray-800 hover:bg-gray-900 text-white font-semibold py-2 px-4 rounded-lg text-xs transition">
                            + Buat Kelompok Baru
                        </button>
                    </form>

                    <!-- Filter Cepat per Kelompok -->
                    <div class="space-y-1.5 max-h-72 overflow-y-auto pt-2 border-t border-gray-100">
                        <a href="/contacts" class="flex items-center justify-between p-2 rounded-lg text-xs {{ !request()->filled('group_id') ? 'bg-green-50 text-green-800 font-bold' : 'hover:bg-gray-50 text-gray-700' }}">
                            <span>Semua Kontak</span>
                            <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">{{ $totalAllContacts }}</span>
                        </a>
                        <a href="/contacts?group_id=none" class="flex items-center justify-between p-2 rounded-lg text-xs {{ request('group_id') === 'none' ? 'bg-green-50 text-green-800 font-bold' : 'hover:bg-gray-50 text-gray-700' }}">
                            <span>Tanpa Kelompok</span>
                            <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">{{ $totalUngrouped }}</span>
                        </a>

                        @foreach($groups as $grp)
                            <div class="flex items-center justify-between p-2 rounded-lg {{ request('group_id') == $grp->id ? 'bg-green-50' : 'hover:bg-gray-50' }}">
                                <a href="/contacts?group_id={{ $grp->id }}" class="flex-1 text-xs {{ request('group_id') == $grp->id ? 'text-green-800 font-bold' : 'text-gray-700 font-medium' }}">
                                    {{ $grp->name }}
                                    <span class="ml-1 text-[11px] text-gray-400">({{ $grp->contacts_count }})</span>
                                </a>
                                <form action="/contacts/groups/{{ $grp->id }}" method="POST" onsubmit="return confirm('Hapus kelompok {{ $grp->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11px] text-red-500 hover:underline ml-2">Hapus</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Import Excel / CSV -->
                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <h2 class="text-base font-bold text-gray-800 mb-2">Import dari Excel / CSV</h2>
                    <p class="text-xs text-gray-500 mb-4">Mendukung kolom: <code class="bg-gray-100 px-1 rounded">No Member</code>, <code class="bg-gray-100 px-1 rounded">Nama Donatur</code>, <code class="bg-gray-100 px-1 rounded">Nama Fr</code>, <code class="bg-gray-100 px-1 rounded">Alamat Pengambilan</code>, <code class="bg-gray-100 px-1 rounded">Hp</code>.</p>

                    <form action="/contacts/import" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Pilih File (.xlsx / .csv)</label>
                            <input type="file" name="file" accept=".xlsx,.csv,.txt" required
                                class="w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Masukkan ke Kelompok</label>
                            <select name="contact_group_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                <option value="">-- Tanpa Kelompok --</option>
                                @foreach($groups as $grp)
                                    <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <label class="flex items-start gap-2 text-xs text-gray-600 cursor-pointer pt-1">
                            <input type="checkbox" name="group_by_fr" value="1" class="mt-0.5 rounded border-gray-300 text-green-600">
                            <span>Otomatis buat & kelompokkan berdasarkan kolom <strong>Nama Fr</strong></span>
                        </label>

                        <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 px-4 rounded-lg text-xs transition shadow-sm">
                            Upload & Import Kontak
                        </button>
                    </form>
                </div>

            </div>

            <!-- Kolom Kanan: Tambah Manual & Pilih Kontak ke Kelompok -->
            <div class="lg:col-span-8 space-y-6">

                <!-- Form Tambah Kontak Satuan -->
                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <h2 class="text-base font-bold text-gray-800 mb-4">Tambah Kontak Manual</h2>
                    <form action="/contacts" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @csrf
                        <input type="text" name="member_no" placeholder="No Member (opsional)" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <input type="text" name="name" required placeholder="Nama Lengkap *" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <input type="text" name="phone" required placeholder="No HP (mis: 082134735573) *" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <input type="text" name="fr_name" placeholder="Nama FR / Kategori (opsional)" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <input type="text" name="address" placeholder="Alamat Pengambilan (opsional)" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <select name="contact_group_id" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            <option value="">-- Pilih Kelompok --</option>
                            @foreach($groups as $grp)
                                <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                            @endforeach
                        </select>
                        <div class="sm:col-span-2 lg:col-span-3">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-5 rounded-lg text-xs transition">
                                Simpan Kontak
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Tabel Kontak & Pilihan Massal ke Kelompok -->
                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                        <h2 class="text-base font-bold text-gray-800">Daftar Kontak ({{ $contacts->total() }})</h2>
                        <form action="/contacts" method="GET" class="flex flex-wrap gap-2">
                            @if(request()->filled('group_id'))
                                <input type="hidden" name="group_id" value="{{ request('group_id') }}">
                            @endif
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, HP, member, FR..."
                                class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs">
                            <button type="submit" class="px-3 py-1.5 bg-gray-800 text-white rounded-lg text-xs font-semibold">Cari</button>
                        </form>
                    </div>

                    @if($duplicateCount > 0)
                        <div class="mb-3 p-3 bg-yellow-50 border border-yellow-200 rounded-lg flex flex-wrap items-center gap-3 text-xs text-yellow-800">
                            <span class="flex-1">Ada {{ $duplicateCount }} kontak ganda dengan nomor WhatsApp yang sama.</span>
                            <a href="/contacts?duplicates=1" class="font-semibold hover:underline">Lihat</a>
                            <form action="/contacts/merge-duplicates" method="POST" onsubmit="return confirm('Gabungkan kontak bernomor sama? Kontak tertua dipertahankan beserta kelompoknya, data kosongnya dilengkapi, lalu duplikatnya dihapus permanen.');">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 bg-yellow-600 hover:bg-yellow-700 text-white rounded-md font-semibold">Gabungkan</button>
                            </form>
                        </div>
                    @endif

                    <form action="/contacts/bulk" method="POST">
                        @csrf
                        <!-- Toolbar Pilih Kontak ke Kelompok -->
                        <div class="mb-3 p-2.5 bg-gray-50 rounded-lg border border-gray-200 flex flex-wrap items-center gap-2">
                            <span class="text-xs font-medium text-gray-600">Kontak dicentang:</span>
                            <select name="target_group" class="rounded-md border border-gray-300 px-2.5 py-1 text-xs bg-white">
                                <option value="none">-- Keluarkan dari Kelompok --</option>
                                @foreach($groups as $grp)
                                    <option value="{{ $grp->id }}">Masukkan ke: {{ $grp->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" name="action" value="move_group"
                                class="px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded-md text-xs font-semibold">
                                Terapkan Kelompok
                            </button>
                            <button type="submit" name="action" value="delete" onclick="return confirm('Hapus semua kontak yang dicentang?');"
                                class="px-3 py-1 bg-red-600 hover:bg-red-700 text-white rounded-md text-xs font-semibold ml-auto">
                                Hapus Terpilih
                            </button>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-gray-200 text-gray-500">
                                        <th class="py-2.5 px-2 w-8">
                                            <input type="checkbox" onclick="document.querySelectorAll('.contact-cb').forEach(cb => cb.checked = this.checked)">
                                        </th>
                                        <th class="py-2.5 px-2">No Member</th>
                                        <th class="py-2.5 px-2">Nama Donatur</th>
                                        <th class="py-2.5 px-2">No WhatsApp</th>
                                        <th class="py-2.5 px-2">Nama FR & Alamat</th>
                                        <th class="py-2.5 px-2">Kelompok</th>
                                        <th class="py-2.5 px-2 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($contacts as $c)
                                        <tr class="hover:bg-gray-50">
                                            <td class="py-2.5 px-2">
                                                <input type="checkbox" name="contact_ids[]" value="{{ $c->id }}" class="contact-cb">
                                            </td>
                                            <td class="py-2.5 px-2 font-mono text-gray-500">{{ $c->member_no ?? '-' }}</td>
                                            <td class="py-2.5 px-2 font-semibold text-gray-800">{{ $c->name }}</td>
                                            <td class="py-2.5 px-2 font-mono text-green-700">+{{ $c->phone }}</td>
                                            <td class="py-2.5 px-2 text-gray-500">
                                                @if($c->fr_name)<span class="font-semibold text-gray-700">{{ $c->fr_name }}</span> - @endif
                                                {{ \Illuminate\Support\Str::limit($c->address, 30) }}
                                            </td>
                                            <td class="py-2.5 px-2">
                                                @if($c->group)
                                                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-medium">{{ $c->group->name }}</span>
                                                @else
                                                    <span class="text-gray-400">-</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-2 text-right">
                                                <button type="button" data-edit-contact="{{ json_encode($c->only(['id', 'member_no', 'name', 'phone', 'fr_name', 'address', 'contact_group_id'])) }}" class="text-blue-600 hover:underline mr-2">Edit</button>
                                                <button type="button" onclick="deleteSingleContact({{ $c->id }})" class="text-red-600 hover:underline">Hapus</button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="py-6 text-center text-gray-400">Belum ada data kontak.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </form>

                    <div class="mt-4">
                        {{ $contacts->links() }}
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Modal Edit Kontak -->
    <div id="editContactModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-xl shadow-lg p-6 w-full max-w-md max-h-full overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="editContactTitle">
            <h3 id="editContactTitle" class="text-base font-bold text-gray-800 mb-3">Edit Kontak</h3>
            <form id="editContactForm" method="POST" class="space-y-3">
                @csrf
                @method('PUT')
                <label class="block text-xs font-medium text-gray-700">Nama Lengkap *
                    <input type="text" name="name" required maxlength="150" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </label>
                <label class="block text-xs font-medium text-gray-700">No HP *
                    <input type="text" name="phone" required maxlength="25" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </label>
                <label class="block text-xs font-medium text-gray-700">No Member
                    <input type="text" name="member_no" maxlength="50" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </label>
                <label class="block text-xs font-medium text-gray-700">Nama FR / Kategori
                    <input type="text" name="fr_name" maxlength="100" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </label>
                <label class="block text-xs font-medium text-gray-700">Alamat Pengambilan
                    <input type="text" name="address"  class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </label>
                <label class="block text-xs font-medium text-gray-700">Kelompok
                    <select name="contact_group_id" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <option value="">-- Tanpa Kelompok --</option>
                        @foreach($groups as $grp)
                            <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" id="editContactCancel" class="px-4 py-2 text-xs font-semibold rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700">Batal</button>
                    <button type="submit" class="px-4 py-2 text-xs font-semibold rounded-lg bg-blue-600 hover:bg-blue-700 text-white">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <form id="singleDeleteForm" method="POST" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    <script>
        function deleteSingleContact(id) {
            if (!confirm('Hapus kontak ini?')) return;
            const form = document.getElementById('singleDeleteForm');
            form.action = '/contacts/' + id;
            form.submit();
        }

        // Modal edit kontak
        const editModal = document.getElementById('editContactModal');
        const editForm = document.getElementById('editContactForm');
        const closeEdit = () => editModal.classList.add('hidden');

        document.querySelectorAll('[data-edit-contact]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const contact = JSON.parse(btn.dataset.editContact);
                editForm.action = '/contacts/' + contact.id;
                ['name', 'phone', 'member_no', 'fr_name', 'address', 'contact_group_id'].forEach((field) => {
                    editForm.elements[field].value = contact[field] ?? '';
                });
                editModal.classList.remove('hidden');
                editForm.elements.name.focus();
            });
        });
        document.getElementById('editContactCancel').addEventListener('click', closeEdit);
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeEdit(); });
    </script>
</body>
</html>