<?php

namespace App\Services\Gold;

use App\Domain\Gold\Exact;
use App\Models\Document;
use App\Models\Gold\GoldAccountSetting;
use App\Models\Subject;
use App\Models\User;
use App\Services\DocumentService;
use Brick\Math\BigDecimal;
use Illuminate\Validation\ValidationException;

/** Strict integer-rial posting adapter for the legacy journal. */
final class GoldAccountingService
{
    public function setting(int $companyId, int $fiscalYearId): GoldAccountSetting
    {
        $setting = GoldAccountSetting::where('company_id', $companyId)
            ->where('fiscal_year_id', $fiscalYearId)->first();
        if (! $setting) {
            throw ValidationException::withMessages(['accounts' => 'ابتدا حساب‌های دفتر کل طلا را تنظیم کنید.']);
        }
        foreach (['sales_subject_id','inventory_subject_id','cogs_subject_id','vat_subject_id'] as $field) {
            $this->assertSubject((int) $setting->$field, $fiscalYearId);
        }
        if (count(array_unique([$setting->sales_subject_id, $setting->inventory_subject_id,
            $setting->cogs_subject_id, $setting->vat_subject_id])) !== 4) {
            throw ValidationException::withMessages(['accounts' => 'چهار حساب فروش، موجودی، بهای تمام‌شده و مالیات باید مجزا باشند.']);
        }

        return $setting;
    }

    public function assertSubject(int $subjectId, int $fiscalYearId): void
    {
        if (! Subject::withoutGlobalScopes()->whereKey($subjectId)
            ->where('fiscal_year_id', $fiscalYearId)->exists()) {
            throw ValidationException::withMessages(['accounts' => 'حساب معین متعلق به سال مالی انتخاب‌شده نیست.']);
        }
    }

    /** @param array<int, array{subject_id:int, value:string, desc:string}> $entries */
    public function post(User $user, int $companyId, int $fiscalYearId, string $title, array $entries): Document
    {
        $balance = BigDecimal::zero();
        $transactions = [];
        foreach ($entries as $entry) {
            $this->assertSubject($entry['subject_id'], $fiscalYearId);
            $amount = Exact::number($entry['value']);
            if ($amount->getScale() !== 0 || $amount->abs()->isGreaterThan('999999999999')) {
                throw ValidationException::withMessages(['amount' => 'مبلغ سند باید ریال صحیح و در محدوده امن باشد.']);
            }
            $balance = $balance->plus($amount);
            $transactions[] = [
                'subject_id' => $entry['subject_id'],
                'value' => (string) $amount,
                'desc' => $entry['desc'],
            ];
        }
        if (count($entries) < 2 || ! $balance->isZero()) {
            throw ValidationException::withMessages(['transactions' => 'سند طلا تراز نیست.']);
        }

        $doc = DocumentService::createDocument($user, [
            'company_id' => $companyId,
            'date' => now()->toDateString(),
            'title' => $title,
        ], $transactions);
        if ((int) $doc->fiscal_year_id !== $fiscalYearId) {
            throw ValidationException::withMessages(['fiscal_year_id' => 'سال مالی سند با معامله یکسان نیست.']);
        }
        DocumentService::changeDocumentStatus($doc, $user, 'approved');

        return $doc->refresh();
    }
}
