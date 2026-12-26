<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InboxMessage extends Model
{
    protected $table = 'inbox_messages';
    protected $guarded = [];
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'replied_at'  => 'datetime',
        ];
    }

    public function device()
    {
        return $this->belongsTo(Device::class);
    }
}
