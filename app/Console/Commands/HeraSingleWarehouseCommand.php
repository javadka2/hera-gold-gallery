<?php

namespace App\Console\Commands;

use App\Models\CompanyIdentity;
use App\Models\FiscalYear;
use App\Models\Warehouse;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class HeraSingleWarehouseCommand extends Command
{
    protected $signature = 'hera:single-warehouse {--apply : Remove only unused default warehouse records}';
    protected $description = 'Verify a single gallery and inspect unused seeded warehouses';

    public function handle(): int
    {
        try {
            $count = DB::transaction(function () {
                if (CompanyIdentity::count() !== 1) {
                    throw new RuntimeException('Expected exactly one company identity. No data changed.');
                }
                $ids = [];
                foreach (FiscalYear::query()->get() as $year) {
                    $warehouses = Warehouse::withoutGlobalScopes()->where('fiscal_year_id', $year->id)->lockForUpdate()->get();
                    if ($warehouses->where('code', 'MAIN')->count() !== 1) {
                        throw new RuntimeException("Fiscal year {$year->year}: expected exactly one MAIN warehouse. No data changed.");
                    }
                    foreach ($warehouses->where('code', '!=', 'MAIN') as $warehouse) {
                        $defaults = ['CENTRAL' => 'انبار مرکزی', 'BRANCH' => 'انبار شعبه', 'DAMAGED' => 'انبار معیوب'];
                        if (! isset($defaults[$warehouse->code]) || $defaults[$warehouse->code] !== $warehouse->name || $warehouse->description) {
                            throw new RuntimeException("Warehouse {$warehouse->id} is not an unused seed default. No data changed.");
                        }
                        foreach (['warehouse_product_stocks' => ['warehouse_id'], 'invoices' => ['warehouse_id'], 'warehouse_transfers' => ['from_warehouse_id', 'to_warehouse_id'], 'products' => ['warehouse_id'], 'invoice_items' => ['warehouse_id']] as $table => $columns) {
                            foreach ($columns as $column) {
                                if (Schema::hasColumn($table, $column) && DB::table($table)->where($column, $warehouse->id)->exists()) {
                                    throw new RuntimeException("Warehouse {$warehouse->id} has a reference in {$table}. No data changed.");
                                }
                            }
                        }
                        $ids[] = $warehouse->id;
                    }
                }
                if ($this->option('apply') && $ids !== []) {
                    DB::table('warehouses')->whereIn('id', $ids)->delete();
                }
                return count($ids);
            });
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        $this->info(($this->option('apply') ? 'Removed ' : 'Safe to remove ').$count.' unused seeded warehouses. MAIN is retained for each fiscal year.');
        return self::SUCCESS;
    }
}
