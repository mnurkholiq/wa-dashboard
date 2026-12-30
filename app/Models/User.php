<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_USER = 'user';
    public const ROLE_ADMIN = 'admin';

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_BLOCKED = 'blocked';

    // role dan status sengaja tidak dimasukkan, agar hanya admin yang bisa mengubahnya
    protected $fillable = [
        'name',
        'email',
        'password',
        'api_key',
        'webhook_url',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    // Token "Ingat saya" ikut diganti agar login lama tidak bisa dipakai lagi
    public function changePassword(string $password): void
    {
        $this->forceFill([
            'password'       => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();
    }

    public function inactiveMessage(): string
    {
        return $this->status === self::STATUS_PENDING
            ? 'Akun Anda masih menunggu persetujuan admin.'
            : 'Akun Anda diblokir. Hubungi admin.';
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->api_key)) {
                $user->api_key = 'wa_live_' . Str::random(32);
            }
        });
    }
}