<?php

namespace App\Services\Gold;

use App\Domain\Gold\Exact;
use App\Enums\SubjectType;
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
        $this->assertAccountMapping($setting->only([
            'sales_subject_id', 'inventory_subject_id', 'cogs_subject_id', 'vat_subject_id',
        ]), $fiscalYearId);

        return $setting;
    }

    /**
     * Catch obviously reversed accounts before any gold journal is posted.
     * This checks normal debit/credit side, NOT the entire chart-of-accounts semantics.
     * Both-sided accounts remain allowed for legacy chart compatibility.
     *
     * @param array<string, int|string> $mapping
     */
    public function assertAccountMapping(array $mapping, int $fiscalYearId): void
    {
        $expected = [
            'sales_subject_id' => [SubjectType::CREDITOR, SubjectType::BOTH],
            'inventory_subject_id' => [SubjectType::DEBTOR, SubjectType::BOTH],
            'cogs_subject_id' => [SubjectType::DEBTOR, SubjectType::BOTH],
            'vat_subject_id' => [SubjectType::CREDITOR, SubjectType::BOTH],
        ];
        $labels = [
            'sales_subject_id' => 'درآمد فروش',
            'inventory_subject_id' => 'موجودی کالا',
            'cogs_subject_id' => 'بهای تمام‌شده',
            'vat_subject_id' => 'مالیات پرداختنی',
        ];
        $ids = array_map('intval', array_values($mapping));
        if (count($ids) !== 4 || in_array(0, $ids, true) || count(array_unique($ids)) !== 4) {
            throw ValidationException::withMessages(['accounts' => 'چهار حساب فروش، موجودی، بهای تمام‌شده و مالیات باید مجزا و معتبر باشند.']);
        }
        foreach ($expected as $field => $allowedTypes) {
            $subjectId = (int) ($mapping[$field] ?? 0);
            $subject = Subject::withoutGlobalScopes()
                ->whereKey($subjectId)->where('fiscal_year_id', $fiscalYearId)->first();
            if (! $subject) {
                throw ValidationException::withMessages(['accounts' => 'حساب معین متعلق به سال مالی انتخاب‌شده نیست.']);
            }
            if (! in_array($subject->type, $allowedTypes, true)) {
                throw ValidationException::withMessages([
                    'accounts' => 'ماهیت حساب «'.$labels[$field].'» با نوع ثبت مالی آن سازگار نیست.',
                ]);
            }
        }
    }

    public function assertSubject(int $subjectId, int $fiscalYearId): void
    {
        if (! Subject::withoutGlobalScopes()->whereKey($subjectId)
            ->where('fiscal_year_id', $fiscalYearId)->exists()) {
            throw ValidationException::withMessages(['accounts' => 'حساب معین متعلق به سال مالی انتخاب‌شده نیست.']);
        }
    }

    /** @param array<int, array{subject_id:int, value:string, desc:string}> $entries */
    public function post(User $user, int $companyId, int $fiscalYearId, string $title, array $entries, ?string $date = null): Document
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
            'date' => $date ?? now()->toDateString(),
            'title' => $title,
        ], $transactions);
        if ((int) $doc->fiscal_year_id !== $fiscalYearId) {
            throw ValidationException::withMessages(['fiscal_year_id' => 'سال مالی سند با معامله یکسان نیست.']);
        }
        DocumentService::changeDocumentStatus($doc, $user, 'approved');

        return $doc->refresh();
    }
}
