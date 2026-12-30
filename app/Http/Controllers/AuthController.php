<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const VALIDATION_MESSAGES = [
        'name.required'      => 'Nama wajib diisi.',
        'name.max'           => 'Nama maksimal :max karakter.',
        'email.required'     => 'Email wajib diisi.',
        'email.email'        => 'Format email tidak benar.',
        'email.max'          => 'Email maksimal :max karakter.',
        'email.unique'       => 'Email ini sudah terdaftar. Silakan masuk atau pakai email lain.',
        'password.required'  => 'Kata sandi wajib diisi.',
        'password.min'       => 'Kata sandi minimal :min karakter.',
        'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
        'current_password.required'         => 'Kata sandi saat ini wajib diisi.',
        'current_password.current_password' => 'Kata sandi saat ini tidak benar.',
    ];

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ], self::VALIDATION_MESSAGES);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            /** @var User $user */
            $user = Auth::user();
            if (!$user->isActive()) {
                Auth::logout();
                return back()->withErrors(['email' => $user->inactiveMessage()])->onlyInput('email');
            }

            $request->session()->regenerate();
            return redirect()->intended('/devices');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak sesuai.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ], self::VALIDATION_MESSAGES);

        // Status awal 'pending' berasal dari nilai default kolom users.status
        User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'api_key'  => 'wa_live_' . Str::random(32),
        ]);

        return redirect('/login')->with('success', 'Pendaftaran berhasil. Anda bisa masuk setelah disetujui admin.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function showChangePassword()
    {
        return view('auth.change-password');
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password'         => 'required|string|min:6|confirmed|different:current_password',
        ], self::VALIDATION_MESSAGES);

        /** @var User $user */
        $user = Auth::user();
        $user->changePassword($data['password']);

        return back()->with('success', 'Kata sandi berhasil diganti. Perangkat lain yang memakai akun ini otomatis keluar.');
    }

    public function regenerateApiKey()
    {
        /** @var User $user */
        $user = Auth::user();
        $user->update([
            'api_key' => 'wa_live_' . Str::random(32),
        ]);

        return back()->with('success', 'API Key baru berhasil dibuat. Perbarui kunci pada aplikasi eksternal Anda.');
    }
}