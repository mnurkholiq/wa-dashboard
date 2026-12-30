<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderByRaw("FIELD(status, 'pending', 'active', 'blocked')")
            ->orderByDesc('id')
            ->get();

        return view('users', compact('users'));
    }

    public function updateStatus(Request $request, $id)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([User::STATUS_ACTIVE, User::STATUS_BLOCKED])],
        ]);

        $user = $this->findOtherUser($id);
        $user->forceFill(['status' => $data['status']])->save();

        $result = $data['status'] === User::STATUS_ACTIVE ? 'sekarang aktif' : 'diblokir';
        return back()->with('success', "Akun {$user->name} {$result}.");
    }

    public function updateRole(Request $request, $id)
    {
        $data = $request->validate([
            'role' => ['required', Rule::in([User::ROLE_USER, User::ROLE_ADMIN])],
        ]);

        $user = $this->findOtherUser($id);
        if (!$user->isActive()) {
            return back()->with('error', 'Aktifkan akun ini dulu sebelum mengubah perannya.');
        }

        $user->forceFill(['role' => $data['role']])->save();

        $result = $data['role'] === User::ROLE_ADMIN ? 'sekarang menjadi admin' : 'bukan admin lagi';
        return back()->with('success', "{$user->name} {$result}.");
    }

    // Kata sandi baru hanya ditampilkan sekali; yang tersimpan di database tetap hash
    public function resetPassword($id)
    {
        $user = $this->findOtherUser($id);
        if (!$user->isActive()) {
            return back()->with('error', 'Aktifkan akun ini dulu sebelum mereset kata sandinya.');
        }

        $password = $this->generatePassword();
        $user->changePassword($password);

        return back()->with('newPassword', [
            'name'     => $user->name,
            'email'    => $user->email,
            'password' => Crypt::encryptString($password),
        ]);
    }

    // Tanpa karakter yang mirip (0/O, 1/l/I) agar mudah diketik ulang
    private function generatePassword(int $length = 10): string
    {
        $characters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $password = '';
        for ($i = 0; $i < $length; $i++) {
            $password .= $characters[random_int(0, strlen($characters) - 1)];
        }

        return $password;
    }

    // Hanya pendaftar yang belum disetujui yang boleh dihapus, jadi data pengguna lain tidak ikut hilang
    public function reject($id)
    {
        $user = $this->findOtherUser($id);
        $deleted = User::whereKey($user->id)->where('status', User::STATUS_PENDING)->delete();

        return $deleted
            ? back()->with('success', "Pendaftaran {$user->name} ditolak dan dihapus.")
            : back()->with('error', 'Akun ini sudah pernah disetujui. Gunakan Blokir untuk menghentikannya.');
    }

    // Admin tidak bisa mengubah akunnya sendiri, sehingga selalu tersisa minimal satu admin aktif
    private function findOtherUser($id): User
    {
        $user = User::findOrFail($id);
        abort_if($user->id === Auth::id(), 403, 'Anda tidak bisa mengubah akun sendiri.');

        return $user;
    }
}
