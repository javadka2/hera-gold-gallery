<?php

namespace App\Models\Gold;

use Illuminate\Database\Eloquent\Model;

class GoldTaxPolicy extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        $block = function (): void {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'audit' => 'رکورد قطعی/نسخه‌دار قابل حذف یا بازنویسی نیست.',
            ]);
        };
        static::updating($block);
        static::deleting($block);
    }

    protected $casts = ['effective_from' => 'date'];
}
