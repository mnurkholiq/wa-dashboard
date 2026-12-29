<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Device extends Model
{
    // Mencegah error Mass Assignment
    protected $guarded = [];

    protected $hidden = ['api_key'];

    // Jika di SQL sebelumnya Anda tidak membuat kolom created_at & updated_at, set ini ke false.
    // Jika Anda sudah membuatnya, abaikan baris ini.
    public $timestamps = false; 

    protected static function booted(): void
    {
        static::creating(function (Device $device) {
            $device->api_key ??= self::newApiKey();
        });
    }

    public static function newApiKey(): string
    {
        return 'wa_dev_' . Str::random(40);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}