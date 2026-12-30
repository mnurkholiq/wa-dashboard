<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - WA Broadcast Management</title>
    @include('partials.favicon')
    <style>
        /* Sembunyikan ikon mata bawaan Edge agar tidak dobel */
        input::-ms-reveal { display: none; }
    </style>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white rounded-xl shadow-sm border border-gray-100 p-6 md:p-8">
        <div class="mb-6 text-center">
            <img src="/images/logo-nh-wa.svg?v=1" alt="" width="96" height="96" class="w-24 h-24 mx-auto mb-3">
            <h1 class="text-2xl font-bold text-gray-900 leading-tight">WA Broadcast Management</h1>
            <p class="text-base font-medium text-gray-500">Nurul Hayat Malang</p>
        </div>

        @if(session('success'))
            <div class="mb-4 bg-green-50 border border-green-300 text-green-700 px-4 py-3 rounded-lg text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-lg text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="/login" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@kantor.com"
                    class="w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Kata Sandi</label>
                <div class="relative">
                    <input type="password" id="password" name="password" required placeholder="••••••••" autocomplete="current-password"
                        class="w-full rounded-lg border border-gray-300 pl-3.5 pr-12 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                    <button type="button" id="togglePassword" aria-label="Lihat kata sandi" title="Lihat kata sandi" aria-controls="password"
                        class="absolute inset-y-0 right-0 w-11 flex items-center justify-center rounded-r-lg text-gray-400 hover:text-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500">
                        <svg id="iconShow" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg id="iconHide" class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path d="M4 4l16 16"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center gap-2 text-gray-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-gray-300 text-green-600 focus:ring-green-500">
                    <span>Ingat saya</span>
                </label>
            </div>

            <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 px-4 rounded-lg transition text-sm shadow-sm">
                Masuk ke Dashboard
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-500">
            Belum punya akun?
            <a href="/register" class="text-green-600 hover:underline font-semibold">Daftar sekarang</a>
        </p>
    </div>

    <script>
        const passwordInput = document.getElementById('password');
        const togglePassword = document.getElementById('togglePassword');

        togglePassword.addEventListener('click', () => {
            const show = passwordInput.type === 'password';
            const label = show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi';

            passwordInput.type = show ? 'text' : 'password';
            togglePassword.setAttribute('aria-label', label);
            togglePassword.title = label;
            document.getElementById('iconShow').classList.toggle('hidden', show);
            document.getElementById('iconHide').classList.toggle('hidden', !show);
        });
    </script>
</body>
</html>