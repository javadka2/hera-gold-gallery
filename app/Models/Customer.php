<?php

namespace App\Models;

use App\Enums\CustomerType;
use App\Models\Concerns\HasFiscalYear;
use App\Models\Gold\GoldCrmFollowup;
use App\Models\Scopes\FiscalYearScope;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;
    use HasFiscalYear;

    protected $fillable = [
        'name',
        'subject_id',
        'phone',
        'mobile',
        'fax',
        'address',
        'postal_code',
        'email',
        'ecnmcs_code',
        'personal_code',
        'web_page',
        'responsible',
        'connector',
        'group_id',
        'desc',
        'balance',
        'credit',
        'rep_via_email',
        'acc_name_1',
        'acc_no_1',
        'acc_bank_1',
        'acc_name_2',
        'acc_no_2',
        'acc_bank_2',
        'introducer_id',
        'commission',
        'marked',
        'reason',
        'disc_rate',
        'company_id',
        'type',
        'is_customer',
        'is_supplier',
    ];

    protected $casts = [
        'is_customer' => 'boolean',
        'is_supplier' => 'boolean',
    ];

    protected $attributes = [
        'connector' => '',
        'mobile' => '',
        'balance' => 0,
        'credit' => 0,
        'commission' => '',
        'marked' => 0,
        'reason' => '',
        'disc_rate' => '',
        'address' => '',
        'web_page' => '',
        'responsible' => '',
        'desc' => '',
        'postal_code' => '',
    ];

    protected function type(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value === null
                ? null
                : CustomerType::fromName($value),

            set: fn ($value) => $value === null
                ? null
                : CustomerType::fromName($value)->value,
        );
    }

    public static function booted(): void
    {
        static::addGlobalScope(new FiscalYearScope);
    }

    public function subject()
    {
        return $this->morphOne(Subject::class, 'subjectable');
    }

    public function group()
    {
        return $this->belongsTo(CustomerGroup::class, 'group_id');
    }

    public function introducer()
    {
        return $this->belongsTo(Customer::class, 'introducer_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'customer_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'customer_id');
    }

    public function followups(): HasMany
    {
        return $this->hasMany(GoldCrmFollowup::class, 'customer_id');
    }

    public function scopeCustomers($query)
    {
        return $query->where('is_customer', true);
    }

    public function scopeSuppliers($query)
    {
        return $query->where('is_supplier', true);
    }
}
