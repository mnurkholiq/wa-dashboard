<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AutoReply extends Model
{
    protected $table = 'auto_replies';
    protected $guarded = [];
    public $timestamps = false;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * Cari aturan aktif yang cocok. Prioritas: exact, contains, default.
     * Pada tingkat yang sama, aturan khusus perangkat didahulukan,
     * lalu kata kunci yang lebih panjang.
     */
    public static function findMatch(Device $device, string $text): ?self
    {
        $text = mb_strtolower(trim($text));

        $rules = self::where('user_id', $device->user_id)
            ->where('is_active', true)
            ->where(function ($q) use ($device) {
                $q->whereNull('device_id')->orWhere('device_id', $device->id);
            })
            ->orderBy('id')
            ->get()
            ->sortBy([
                fn ($a, $b) => ($b->device_id !== null) <=> ($a->device_id !== null),
                fn ($a, $b) => mb_strlen((string) $b->keyword) <=> mb_strlen((string) $a->keyword),
            ]);

        foreach (['exact', 'contains', 'default'] as $type) {
            foreach ($rules->where('match_type', $type) as $rule) {
                $keyword = mb_strtolower(trim((string) $rule->keyword));

                $matched = match ($type) {
                    'exact'    => $keyword !== '' && $text === $keyword,
                    'contains' => $keyword !== '' && str_contains($text, $keyword),
                    'default'  => true,
                };

                if ($matched) {
                    return $rule;
                }
            }
        }

        return null;
    }
}
