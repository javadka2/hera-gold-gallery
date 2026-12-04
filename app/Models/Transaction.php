<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Gold\GoldDeal;
use App\Models\Gold\GoldPiece;
use Illuminate\Validation\ValidationException;

class Transaction extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        $preventRewrite = function (Transaction $transaction): void {
            if (! $transaction->document_id) {
                return;
            }
            if (GoldDeal::where('document_id', $transaction->document_id)->exists()
                || GoldPiece::where('acquisition_document_id', $transaction->document_id)->exists()) {
                throw ValidationException::withMessages(['transaction' => 'سطر سند قطعی طلا قابل ویرایش یا حذف مستقیم نیست.']);
            }
        };
        static::updating($preventRewrite);
        static::deleting($preventRewrite);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'subject_id',
        'document_id',
        'user_id',
        'desc',
        'value',
    ];


    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Get the document associated with the transaction.
     */
    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Get the user associated with the transaction.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getDebitAttribute()
    {
        return $this->value < 0 ? formatNumber(-1 * $this->value) : '';
    }

    public function getCreditAttribute()
    {
        return $this->value > 0 ? formatNumber($this->value) : '';
    }
}
