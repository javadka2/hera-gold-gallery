<?php

namespace App\Models\Gold;

use Illuminate\Database\Eloquent\Model;

class GoldPiece extends Model
{
    protected $guarded = [];

    protected $casts = ['reserved_until' => 'datetime', 'making_fee_percent' => 'decimal:2'];

    protected static function booted(): void
    {
        static::updating(function (self $piece): void {
            if ($piece->getRawOriginal('status') === 'sold') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'piece' => 'ویرایش مشخصات قطعه فروخته‌شده ممنوع است.',
                ]);
            }
        });
        static::deleting(function (self $piece): void {
            if ($piece->acquisition_document_id || $piece->status === 'sold') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'piece' => 'حذف کالایی که سابقه حسابداری دارد مجاز نیست.',
                ]);
            }
        });
    }

    public function category()
    {
        return $this->belongsTo(GoldPieceCategory::class, 'category_id');
    }

    public function dealLine()
    {
        return $this->hasOne(GoldDealLine::class, 'gold_piece_id');
    }
}
