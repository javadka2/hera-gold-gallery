<?php

namespace App\Console\Commands;

use App\Models\Subject;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HeraAuditSubjectsCommand extends Command
{
    protected $signature = 'hera:subjects-audit
        {--all : Include every subject instead of only potentially overlapping seeded accounts}
        {--company= : Limit the report to one company ID}
        {--year= : Limit the report to one fiscal year ID}';

    protected $description = 'Read-only audit of chart-of-account usage and dependencies';

    /**
     * Seeded account families that appear to overlap by purpose or label.
     * This is a review list only; it does not declare any account safe to merge.
     */
    private const REVIEW_CODES = [
        '010', '011', '011001', '011002', '012', '012001',
        '013', '013001', '014', '014001',
        '015', '015001', '015002', '016', '017', '018', '018001', '019',
        '020', '020001', '022', '023', '023001',
        '030', '040', '041', '041001', '050', '050001', '050002', '050003',
        '060', '060001', '061', '061001', '061002', '062',
        '064', '065', '066', '066001', '066002', '067', '067001',
        '068', '068001', '070', '070001', '070002',
    ];

    private const SUBJECT_CONFIG_KEYS = [
        'payroll', 'cust_subject', 'cash_book', 'cost', 'sundry_cost',
        'bank', 'income', 'sell_discount', 'buy_discount', 'sell_vat',
        'buy_vat', 'inventory', 'beginning_inventory', 'sales_returns',
        'cost_of_goods_sold', 'cogs_service', 'sales_revenue', 'service_revenue',
        'cheque_documents_receivable', 'cheque_documents_in_collection',
        'cheque_documents_payable',
    ];

    public function handle(): int
    {
        $query = Subject::withoutGlobalScopes()
            ->orderBy('company_id')
            ->orderBy('fiscal_year_id')
            ->orderBy('code');

        if ($this->option('company')) {
            $query->where('company_id', (int) $this->option('company'));
        }

        if ($this->option('year')) {
            $query->where('fiscal_year_id', (int) $this->option('year'));
        }

        if (! $this->option('all')) {
            $query->whereIn('code', self::REVIEW_CODES);
        }

        $subjects = $query->get();
        if ($subjects->isEmpty()) {
            $this->warn('No matching subjects found. Check the company/year filters.');
            $this->line('Read-only audit: no data was changed.');

            return self::SUCCESS;
        }

        $foreignKeys = $this->subjectForeignKeys();
        $rows = [];

        foreach ($subjects as $subject) {
            $referenceCounts = [];

            foreach ($foreignKeys as [$table, $column]) {
                if ($table === 'subjects' && $column === 'parent_id') {
                    continue;
                }

                $count = DB::table($table)->where($column, $subject->id)->count();
                if ($count > 0) {
                    $referenceCounts[] = "{$table}.{$column}:{$count}";
                }
            }

            $configKeys = [];
            if (Schema::hasTable('configs')
                && Schema::hasColumn('configs', 'key')
                && Schema::hasColumn('configs', 'value')) {
                $configKeys = DB::table('configs')
                    ->whereIn('key', self::SUBJECT_CONFIG_KEYS)
                    ->where('value', (string) $subject->id)
                    ->pluck('key')
                    ->map(fn ($key) => (string) $key)
                    ->all();

                if ($configKeys !== []) {
                    $referenceCounts[] = 'configs:'.implode(',', $configKeys);
                }
            }

            $transactionCount = 0;
            $transactionNet = '0';
            if (Schema::hasTable('transactions') && Schema::hasColumn('transactions', 'subject_id')) {
                $transactionCount = DB::table('transactions')->where('subject_id', $subject->id)->count();
                if (Schema::hasColumn('transactions', 'value')) {
                    $transactionNet = (string) DB::table('transactions')
                        ->where('subject_id', $subject->id)
                        ->sum('value');
                }
            }

            $childrenCount = DB::table('subjects')->where('parent_id', $subject->id)->count();
            $parentCode = $subject->parent_id
                ? DB::table('subjects')->where('id', $subject->parent_id)->value('code')
                : null;

            $type = $subject->type instanceof \BackedEnum
                ? $subject->type->value
                : (string) $subject->type;

            $subjectable = $subject->subjectable_type && $subject->subjectable_id
                ? class_basename($subject->subjectable_type).'#'.$subject->subjectable_id
                : '—';

            $rows[] = [
                $subject->company_id,
                $subject->fiscal_year_id,
                $subject->code,
                $subject->name,
                $parentCode ?: '—',
                $type,
                $subject->is_permanent ? 'yes' : 'no',
                $childrenCount,
                $transactionCount,
                $transactionNet,
                $referenceCounts === [] ? '—' : implode(' | ', $referenceCounts),
                $subjectable,
            ];
        }

        $this->table(
            ['Company', 'Fiscal year', 'Code', 'Subject', 'Parent', 'Type', 'Permanent', 'Children', 'Transactions', 'Net', 'Other references', 'Subjectable'],
            $rows
        );

        $this->newLine();
        $this->info('Read-only audit complete. No accounts, transactions, links, or settings were changed.');
        $this->line('Use the reference counts to decide which accounts need a reviewed merge. Similar names alone are not proof of duplication.');

        return self::SUCCESS;
    }

    /**
     * Discover actual database foreign keys pointing to subjects.id. This
     * includes direct references such as products, services, budgets and gold
     * account settings without assuming every migration has the same columns.
     *
     * @return array<int, array{0:string,1:string}>
     */
    private function subjectForeignKeys(): array
    {
        if (DB::getDriverName() === 'mysql') {
            return collect(DB::select(
                "SELECT TABLE_NAME AS table_name, COLUMN_NAME AS column_name
                 FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND REFERENCED_TABLE_NAME = 'subjects'
                   AND REFERENCED_COLUMN_NAME = 'id'
                 ORDER BY TABLE_NAME, COLUMN_NAME"
            ))->map(fn ($row) => [$row->table_name, $row->column_name])->all();
        }

        // Fallback for local SQLite test environments where information_schema
        // is not available. Schema checks keep this list safe across migrations.
        $known = [
            'transactions' => ['subject_id'],
            'customers' => ['subject_id'],
            'customer_groups' => ['subject_id'],
            'bank_accounts' => ['subject_id'],
            'product_groups' => ['buyId', 'sellId', 'income_subject_id', 'sales_returns_subject_id', 'cogs_subject_id', 'inventory_subject_id'],
            'products' => ['income_subject_id', 'sales_returns_subject_id', 'cogs_subject_id', 'inventory_subject_id'],
            'service_groups' => ['subject_id', 'cogs_subject_id', 'sales_returns_subject_id'],
            'services' => ['subject_id', 'cogs_subject_id', 'sales_returns_subject_id'],
            'monthly_budgets' => ['subject_id'],
            'gold_account_settings' => ['sales_subject_id', 'inventory_subject_id', 'cogs_subject_id', 'vat_subject_id'],
        ];

        $keys = [];
        foreach ($known as $table => $columns) {
            foreach ($columns as $column) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    $keys[] = [$table, $column];
                }
            }
        }

        return $keys;
    }
}
