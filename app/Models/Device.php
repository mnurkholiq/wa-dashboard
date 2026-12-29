<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    // Mencegah error Mass Assignment
    protected $guarded = [];

    // Jika di SQL sebelumnya Anda tidak membuat kolom created_at & updated_at, set ini ke false.
    // Jika Anda sudah membuatnya, abaikan baris ini.
    public $timestamps = false; 

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}