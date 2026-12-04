<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    public function run(?int $companyId = null): void
    {
        $companyId ??= (int) getActiveLegacyCompany();

        foreach ([
            ['name' => 'انبار اصلی', 'code' => 'MAIN'],
        ] as $warehouse) {
            Warehouse::withoutGlobalScopes()->firstOrCreate(
                ['company_id' => $companyId, 'code' => $warehouse['code']],
                ['name' => $warehouse['name']],
            );
        }
    }
}
