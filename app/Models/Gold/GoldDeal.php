<?php

namespace App\Models\Gold;

use Illuminate\Database\Eloquent\Model;

class GoldDeal extends Model
{
    protected $guarded = [];

    protected $casts = ['pricing_snapshot' => 'array', 'posted_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(function (self $deal): void {
            if ($deal->getRawOriginal('status') === 'posted') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'gold_audit' => 'معامله قطعی فقط با سند اصلاحی قابل تغییر است.',
                ]);
            }
        });
        static::deleting(function (self $deal): void {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'gold_audit' => 'حذف معامله طلا ممنوع است.',
            ]);
        });
    }

    public function lines()
    {
        return $this->hasMany(GoldDealLine::class);
    }
}
