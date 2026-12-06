<?php

namespace App\Models\Gold;

use App\Enums\ChequeType;
use App\Models\Payment;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'gold_deal_id');
    }

    public function paidAmountRial(?Payment $except = null): string
    {
        $amount = $this->payments()
            ->whereNotNull('document_id')
            ->when($except, fn ($query) => $query->where('id', '!=', $except->getKey()))
            ->where(function ($query) {
                $query->whereNull('cheque_id')
                    ->orWhereHas('cheque', fn ($cheque) => $cheque->whereNotIn('status', [
                        ChequeType::RETURNED->value,
                        ChequeType::CANCELLED->value,
                    ]));
            })
            ->sum('amount');

        return (string) BigDecimal::of((string) $amount)->toScale(0);
    }

    public function remainingAmountRial(?Payment $except = null): string
    {
        $remaining = BigDecimal::of((string) $this->total_rial)->minus($this->paidAmountRial($except));

        return $remaining->isNegative() ? '0' : (string) $remaining->toScale(0);
    }
}
