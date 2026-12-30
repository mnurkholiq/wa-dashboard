<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password - WA Broadcast Management</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white rounded-xl shadow-sm border border-gray-100 p-6 md:p-8">
        <div class="mb-6 text-center">
            @include('partials.auth-brand')
            <h2 class="mt-5 text-lg font-bold text-gray-800">Ganti Password</h2>
            <p class="text-sm text-gray-500 mt-1">{{ Auth::user()->name }} ({{ Auth::user()->email }})</p>
        </div>

        @if(session('success'))
            <div class="mb-4 bg-green-50 border border-green-300 text-green-700 px-4 py-3 rounded-lg text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-lg text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="/password" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                @include('partials.password-input', ['name' => 'current_password', 'label' => 'Kata Sandi Saat Ini', 'placeholder' => '••••••••', 'autocomplete' => 'current-password'])
            </div>
            <div>
                @include('partials.password-input', ['name' => 'password', 'label' => 'Kata Sandi Baru', 'placeholder' => 'Minimal 6 karakter', 'autocomplete' => 'new-password'])
            </div>
            <div>
                @include('partials.password-input', ['name' => 'password_confirmation', 'label' => 'Konfirmasi Kata Sandi Baru', 'placeholder' => 'Ulangi kata sandi baru', 'autocomplete' => 'new-password'])
            </div>

            <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 px-4 rounded-lg transition text-sm shadow-sm">
                Simpan
            </button>
        </form>

        <p class="mt-6 text-center text-sm">
            <a href="/devices" class="text-green-600 hover:underline font-semibold">Kembali ke dashboard</a>
        </p>
    </div>

    @include('partials.password-toggle')
</body>
</html>
