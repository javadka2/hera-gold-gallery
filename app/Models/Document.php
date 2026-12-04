<?php

namespace App\Models;

use App\Models\Concerns\HasFiscalYear;
use App\Models\Gold\GoldDeal;
use App\Models\Gold\GoldPiece;
use Illuminate\Validation\ValidationException;
use App\Models\Scopes\FiscalYearScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;
    use HasFiscalYear;

    public $timestamps = true;

    protected $casts = [
        'date' => 'date',
        'approved_at' => 'date',
    ];

    protected $fillable = [
        'number',
        'date',
        'title',
        'creator_id',
        'company_id',
        'documentable_id',
        'documentable_type',
        'approved_at',
        'approver_id',
    ];

    public static function booted(): void
    {
        static::addGlobalScope(new FiscalYearScope);
        $preventRewrite = function (Document $document): void {
            if (GoldDeal::where('document_id', $document->id)->exists()
                || GoldPiece::where('acquisition_document_id', $document->id)->exists()) {
                throw ValidationException::withMessages(['document' => 'سند متعلق به معامله قطعی طلاست و ویرایش یا حذف مستقیم آن مجاز نیست.']);
            }
        };
        static::updating($preventRewrite);
        static::deleting($preventRewrite);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function getFormattedDateAttribute()
    {
        return formatDate($this->date ?? now());
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class, 'document_id');
    }

    public function documentable()
    {
        return $this->morphTo();
    }

    public function documentFiles()
    {
        return $this->hasMany(DocumentFile::class);
    }
}
