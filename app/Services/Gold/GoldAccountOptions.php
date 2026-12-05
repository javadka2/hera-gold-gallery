<?php

namespace App\Services\Gold;

use App\Models\Config;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Resolves the four gold-ledger selectors to their own configured account
 * families. Group and item subjects below these roots remain selectable.
 */
final class GoldAccountOptions
{
    /**
     * @var array<string, array{config_key:string, fallback_code:string, label:string, allowed_types:array<int, int>}>
     */
    private const ROLES = [
        'sales_subject_id' => [
            'config_key' => 'sales_revenue',
            'fallback_code' => '050003',
            'label' => 'درآمد فروش',
            'allowed_types' => [2, 3],
        ],
        'inventory_subject_id' => [
            'config_key' => 'inventory',
            'fallback_code' => '019',
            'label' => 'موجودی کالا',
            'allowed_types' => [1, 3],
        ],
        'cogs_subject_id' => [
            'config_key' => 'cost_of_goods_sold',
            'fallback_code' => '070001',
            'label' => 'بهای تمام‌شده کالا',
            'allowed_types' => [1, 3],
        ],
        'vat_subject_id' => [
            'config_key' => 'sell_vat',
            'fallback_code' => '023001',
            'label' => 'مالیات فروش',
            'allowed_types' => [2, 3],
        ],
    ];

    /**
     * @return array<string, Collection<int, Subject>>
     */
    public function forCompanyAndFiscalYear(int $companyId, int $fiscalYearId): array
    {
        $subjects = Subject::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('fiscal_year_id', $fiscalYearId)
            ->orderBy('code')
            ->get();

        // ConfigSeeder stores these mappings per company (unique key + company_id).
        // Some upsert-created config rows have a null fiscal_year_id, so do not
        // apply a fiscal-year filter to this company-level mapping.
        $configValues = Config::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('key', array_column(self::ROLES, 'config_key'))
            ->pluck('value', 'key');

        $childrenByParent = $subjects->groupBy(
            fn (Subject $subject): int => (int) ($subject->parent_id ?? 0)
        );

        $options = [];
        $assignedIds = [];

        foreach (self::ROLES as $field => $role) {
            $configuredRootId = (int) ($configValues->get($role['config_key']) ?? 0);
            $root = $configuredRootId > 0
                ? $subjects->firstWhere('id', $configuredRootId)
                : null;

            // A company-level config can still point at the previous fiscal
            // year's subject ID. Resolve that ID to its code, then find the
            // corresponding subject in the active fiscal year.
            if (! $root && $configuredRootId > 0) {
                $configuredCode = Subject::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->whereKey($configuredRootId)
                    ->value('code');

                if ($configuredCode) {
                    $root = $subjects->firstWhere('code', $configuredCode);
                }
            }

            // ConfigSeeder's canonical account code is the final fallback
            // when no usable company-level mapping exists.
            $root ??= $subjects->firstWhere('code', $role['fallback_code']);

            if (! $root) {
                $options[$field] = collect();

                continue;
            }

            // Follow parent_id relationships, not code prefixes, so only
            // actual descendants of this configured account are included.
            $queue = [(int) $root->getKey()];
            $branchIds = [];

            while ($queue !== []) {
                $subjectId = array_pop($queue);

                if (isset($branchIds[$subjectId])) {
                    continue;
                }

                $branchIds[$subjectId] = true;

                foreach ($childrenByParent->get($subjectId, collect()) as $child) {
                    $queue[] = (int) $child->getKey();
                }
            }

            $roleOptions = $subjects
                ->filter(fn (Subject $subject): bool => isset($branchIds[(int) $subject->getKey()]))
                ->filter(function (Subject $subject) use ($role): bool {
                    $type = $subject->type instanceof \BackedEnum
                        ? $subject->type->value
                        : (int) $subject->type;

                    return in_array($type, $role['allowed_types'], true);
                })
                // A misconfigured nested/overlapping root must not cause the
                // same account to appear in more than one selector.
                ->reject(fn (Subject $subject): bool => isset($assignedIds[(int) $subject->getKey()]))
                ->values();

            foreach ($roleOptions as $subject) {
                $assignedIds[(int) $subject->getKey()] = true;
            }

            $options[$field] = $roleOptions;
        }

        return $options;
    }

    /**
     * Ensure submitted accounts belong to the correct, mutually exclusive
     * account families before saving the gold settings.
     *
     * @param array<string, int|string> $mapping
     */
    public function assertMapping(array $mapping, int $companyId, int $fiscalYearId): void
    {
        $fields = array_keys(self::ROLES);
        $ids = array_map(
            fn (string $field): int => (int) ($mapping[$field] ?? 0),
            $fields
        );

        if (count($ids) !== 4 || in_array(0, $ids, true) || count(array_unique($ids)) !== 4) {
            throw ValidationException::withMessages([
                'accounts' => 'چهار حساب فروش، موجودی، بهای تمام‌شده و مالیات باید مجزا و معتبر باشند.',
            ]);
        }

        $options = $this->forCompanyAndFiscalYear($companyId, $fiscalYearId);

        foreach (self::ROLES as $field => $role) {
            $subjectId = (int) ($mapping[$field] ?? 0);
            $isAllowed = ($options[$field] ?? collect())->contains(
                fn (Subject $subject): bool => (int) $subject->getKey() === $subjectId
            );

            if (! $isAllowed) {
                throw ValidationException::withMessages([
                    'accounts' => 'حساب انتخاب‌شده برای «'.$role['label'].'» باید از حساب اصلی تعریف‌شده برای همین کاربرد یا زیرحساب‌های همان گروه باشد.',
                ]);
            }
        }
    }
}
