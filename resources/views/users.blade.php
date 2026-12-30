<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengguna - WhatsApp Gateway</title>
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
                <a href="/autoreplies" class="px-4 py-2 text-sm font-semibold rounded-lg text-gray-600 hover:bg-gray-100">Auto-Reply & Inbox</a>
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

        @if(session('newPassword'))
            <div class="bg-green-50 border border-green-400 text-green-900 px-4 py-4 rounded-lg text-sm">
                <p class="font-semibold">Password baru untuk {{ session('newPassword.name') }} ({{ session('newPassword.email') }})</p>
                <div class="flex flex-wrap items-center gap-2 mt-2">
                    <code id="newPassword" class="px-3 py-2 rounded-lg bg-white border border-green-300 text-base font-mono select-all">{{ Crypt::decryptString(session('newPassword.password')) }}</code>
                    <button type="button" id="copyPassword" class="px-3 py-2 text-xs font-semibold rounded-lg bg-green-600 hover:bg-green-700 text-white">Salin</button>
                </div>
                <p class="mt-2 text-xs">Salin sekarang, karena password ini hanya ditampilkan sekali. Minta pengguna menggantinya lewat tautan Ganti Password di samping tombol Keluar.</p>
            </div>
            <script>
                document.getElementById('copyPassword').addEventListener('click', async (event) => {
                    const button = event.currentTarget;
                    const code = document.getElementById('newPassword');
                    try {
                        await navigator.clipboard.writeText(code.textContent);
                        button.textContent = 'Tersalin';
                    } catch (error) {
                        window.getSelection().selectAllChildren(code);
                        button.textContent = 'Tekan Ctrl+C';
                    }
                });
            </script>
        @endif

        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <h1 class="text-xl font-bold text-gray-900">Pengguna</h1>
            <p class="text-sm text-gray-500 mt-1 mb-4">Pendaftar baru tidak bisa masuk sebelum Anda menyetujuinya.</p>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="py-2 pr-4 font-semibold">Nama</th>
                            <th class="py-2 pr-4 font-semibold">Terdaftar</th>
                            <th class="py-2 pr-4 font-semibold">Peran</th>
                            <th class="py-2 pr-4 font-semibold">Status</th>
                            <th class="py-2 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($users as $user)
                            <tr>
                                <td class="py-3 pr-4">
                                    <p class="font-semibold text-gray-800">{{ $user->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $user->email }}</p>
                                </td>
                                <td class="py-3 pr-4 text-gray-600 whitespace-nowrap">{{ $user->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td class="py-3 pr-4 text-gray-600">{{ $user->isAdmin() ? 'Admin' : 'Pengguna' }}</td>
                                <td class="py-3 pr-4 whitespace-nowrap">
                                    @if($user->status === 'pending')
                                        <span class="px-2 py-1 text-xs font-semibold rounded bg-yellow-100 text-yellow-800">Menunggu</span>
                                    @elseif($user->isActive())
                                        <span class="px-2 py-1 text-xs font-semibold rounded bg-green-100 text-green-800">Aktif</span>
                                    @else
                                        <span class="px-2 py-1 text-xs font-semibold rounded bg-red-100 text-red-800">Diblokir</span>
                                    @endif
                                </td>
                                <td class="py-3">
                                    <div class="flex justify-end items-center gap-3 whitespace-nowrap">
                                        @if($user->id === Auth::id())
                                            <span class="text-xs text-gray-400">Akun Anda</span>
                                        @else
                                            @if($user->isActive())
                                                <form action="/users/{{ $user->id }}/role" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="role" value="{{ $user->isAdmin() ? 'user' : 'admin' }}">
                                                    <button type="submit" onclick="return confirm('{{ $user->isAdmin() ? 'Cabut peran admin akun ini?' : 'Jadikan akun ini admin? Admin bisa menyetujui dan memblokir pengguna lain.' }}')" class="text-xs font-semibold text-blue-600 hover:underline">{{ $user->isAdmin() ? 'Cabut Admin' : 'Jadikan Admin' }}</button>
                                                </form>
                                                <form action="/users/{{ $user->id }}/reset-password" method="POST">
                                                    @csrf
                                                    <button type="submit" onclick="return confirm('Buat password baru untuk akun ini? Password lamanya langsung tidak berlaku.')" class="text-xs font-semibold text-blue-600 hover:underline">Reset Password</button>
                                                </form>
                                                <form action="/users/{{ $user->id }}/status" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="status" value="blocked">
                                                    <button type="submit" onclick="return confirm('Blokir akun ini? Login, API, broadcast, dan auto-reply miliknya akan berhenti.')" class="text-xs font-semibold text-red-600 hover:underline">Blokir</button>
                                                </form>
                                            @else
                                                <form action="/users/{{ $user->id }}/status" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="status" value="active">
                                                    <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-green-600 hover:bg-green-700 text-white">{{ $user->status === 'pending' ? 'Setujui' : 'Buka Blokir' }}</button>
                                                </form>
                                                @if($user->status === 'pending')
                                                    <form action="/users/{{ $user->id }}" method="POST">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" onclick="return confirm('Tolak dan hapus pendaftaran ini?')" class="text-xs font-semibold text-red-600 hover:underline">Tolak</button>
                                                    </form>
                                                @endif
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
