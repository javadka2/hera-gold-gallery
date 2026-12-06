<?php

namespace Tests\Feature\Gold;

use App\Enums\SubjectType;
use App\Http\Controllers\Gold\GoldSettingsController;
use App\Models\Company;
use App\Models\Config;
use App\Models\Gold\GoldAccountSetting;
use App\Models\Subject;
use App\Services\Gold\GoldAccountOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GoldSettingsAccountOptionsTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create(['fiscal_year' => 1405]);
        $year = $this->company->fiscalYear;

        config([
            'active-company-id' => $year->company_identity_id,
            'active-legacy-company-id' => $this->company->id,
            'active-fiscal-year-id' => $year->id,
        ]);
    }

    private function createSubject(
        string $code,
        SubjectType $type,
        ?Subject $parent = null,
        ?Company $company = null
    ): Subject {
        return Subject::create([
            'company_id' => ($company ?? $this->company)->id,
            'name' => 'Account '.$code,
            'code' => $code,
            'parent_id' => $parent?->id,
            'type' => $type,
        ]);
    }

    private function configureGoldRoots(array $roots): void
    {
        $configKeys = [
            'sales_revenue' => $roots['sales']->id,
            'inventory' => $roots['inventory']->id,
            'cost_of_goods_sold' => $roots['cogs']->id,
            'sell_vat' => $roots['vat']->id,
        ];

        foreach ($configKeys as $key => $subjectId) {
            Config::create([
                'key' => $key,
                'value' => (string) $subjectId,
                'desc' => 'Gold account option test',
                'type' => '3',
                'category' => '1',
                'company_id' => $this->company->id,
            ]);

            // ConfigSeeder uses upsert and may leave this company-level row
            // without a fiscal_year_id. The resolver must still read it.
            DB::table('configs')
                ->where('company_id', $this->company->id)
                ->where('key', $key)
                ->update(['fiscal_year_id' => null]);
        }
    }

    public function test_each_gold_selector_contains_only_its_configured_account_family(): void
    {
        $sales = $this->createSubject('050003', SubjectType::CREDITOR);
        $inventory = $this->createSubject('019', SubjectType::DEBTOR);
        $cogs = $this->createSubject('070001', SubjectType::DEBTOR);
        $vat = $this->createSubject('023001', SubjectType::BOTH);

        $salesChild = $this->createSubject('050003001', SubjectType::CREDITOR, $sales);
        $inventoryChild = $this->createSubject('019001', SubjectType::DEBTOR, $inventory);
        $cogsChild = $this->createSubject('070001001', SubjectType::DEBTOR, $cogs);
        $vatChild = $this->createSubject('023001001', SubjectType::BOTH, $vat);

        // These accounts have compatible natures, but belong to other ledgers.
        $serviceRevenue = $this->createSubject('050002', SubjectType::CREDITOR);
        $rawMaterials = $this->createSubject('015', SubjectType::BOTH);
        $serviceCogs = $this->createSubject('070002', SubjectType::DEBTOR);
        $purchaseVat = $this->createSubject('018001', SubjectType::BOTH);
        $similarLegacyCogs = $this->createSubject('041001', SubjectType::DEBTOR);

        $otherCompany = Company::factory()->create(['fiscal_year' => 1406]);
        $otherYearSales = $this->createSubject('050003', SubjectType::CREDITOR, null, $otherCompany);

        $this->configureGoldRoots(compact('sales', 'inventory', 'cogs', 'vat'));

        $view = app(GoldSettingsController::class)->index(app(GoldAccountOptions::class));
        $data = $view->getData();

        $this->assertSame([$sales->id, $salesChild->id], $data['salesSubjects']->modelKeys());
        $this->assertSame([$inventory->id, $inventoryChild->id], $data['inventorySubjects']->modelKeys());
        $this->assertSame([$cogs->id, $cogsChild->id], $data['cogsSubjects']->modelKeys());
        $this->assertSame([$vat->id, $vatChild->id], $data['vatSubjects']->modelKeys());

        foreach ([
            $data['salesSubjects'],
            $data['inventorySubjects'],
            $data['cogsSubjects'],
            $data['vatSubjects'],
        ] as $options) {
            $this->assertNotContains($serviceRevenue->id, $options->modelKeys());
            $this->assertNotContains($rawMaterials->id, $options->modelKeys());
            $this->assertNotContains($serviceCogs->id, $options->modelKeys());
            $this->assertNotContains($purchaseVat->id, $options->modelKeys());
            $this->assertNotContains($similarLegacyCogs->id, $options->modelKeys());
            $this->assertNotContains($otherYearSales->id, $options->modelKeys());
        }

        $lists = [
            $data['salesSubjects']->modelKeys(),
            $data['inventorySubjects']->modelKeys(),
            $data['cogsSubjects']->modelKeys(),
            $data['vatSubjects']->modelKeys(),
        ];

        for ($i = 0; $i < count($lists); $i++) {
            for ($j = $i + 1; $j < count($lists); $j++) {
                $this->assertSame([], array_values(array_intersect($lists[$i], $lists[$j])));
            }
        }
    }

    public function test_server_side_mapping_rejects_an_account_from_another_role_even_when_its_nature_matches(): void
    {
        $sales = $this->createSubject('050003', SubjectType::CREDITOR);
        $inventory = $this->createSubject('019', SubjectType::DEBTOR);
        $cogs = $this->createSubject('070001', SubjectType::DEBTOR);
        $vat = $this->createSubject('023001', SubjectType::BOTH);
        $serviceRevenue = $this->createSubject('050002', SubjectType::CREDITOR);

        $this->configureGoldRoots(compact('sales', 'inventory', 'cogs', 'vat'));

        $this->expectException(ValidationException::class);

        app(GoldAccountOptions::class)->assertMapping([
            'sales_subject_id' => $serviceRevenue->id,
            'inventory_subject_id' => $inventory->id,
            'cogs_subject_id' => $cogs->id,
            'vat_subject_id' => $vat->id,
        ], $this->company->id, $this->company->fiscalYear->id);
    }

    public function test_existing_mapping_outside_its_account_family_is_reported_without_being_changed(): void
    {
        $sales = $this->createSubject('050003', SubjectType::CREDITOR);
        $inventory = $this->createSubject('019', SubjectType::DEBTOR);
        $cogs = $this->createSubject('070001', SubjectType::DEBTOR);
        $vat = $this->createSubject('023001', SubjectType::BOTH);
        $serviceRevenue = $this->createSubject('050002', SubjectType::CREDITOR);

        $this->configureGoldRoots(compact('sales', 'inventory', 'cogs', 'vat'));

        $settings = GoldAccountSetting::create([
            'company_id' => $this->company->id,
            'fiscal_year_id' => $this->company->fiscalYear->id,
            'sales_subject_id' => $serviceRevenue->id,
            'inventory_subject_id' => $inventory->id,
            'cogs_subject_id' => $cogs->id,
            'vat_subject_id' => $vat->id,
        ]);

        $view = app(GoldSettingsController::class)->index(app(GoldAccountOptions::class));

        $this->assertSame(['حساب درآمد فروش'], $view->getData()['invalidAccountMappings']);
        $this->assertSame($serviceRevenue->id, $settings->fresh()->sales_subject_id);
    }

    public function test_valid_mapping_uses_four_distinct_account_families(): void
    {
        $sales = $this->createSubject('050003', SubjectType::CREDITOR);
        $inventory = $this->createSubject('019', SubjectType::DEBTOR);
        $cogs = $this->createSubject('070001', SubjectType::DEBTOR);
        $vat = $this->createSubject('023001', SubjectType::BOTH);

        $this->configureGoldRoots(compact('sales', 'inventory', 'cogs', 'vat'));

        $options = app(GoldAccountOptions::class);
        $options->assertMapping([
            'sales_subject_id' => $sales->id,
            'inventory_subject_id' => $inventory->id,
            'cogs_subject_id' => $cogs->id,
            'vat_subject_id' => $vat->id,
        ], $this->company->id, $this->company->fiscalYear->id);

        $lists = $options->forCompanyAndFiscalYear($this->company->id, $this->company->fiscalYear->id);
        $this->assertSame([$sales->id], $lists['sales_subject_id']->modelKeys());
        $this->assertSame([$inventory->id], $lists['inventory_subject_id']->modelKeys());
        $this->assertSame([$cogs->id], $lists['cogs_subject_id']->modelKeys());
        $this->assertSame([$vat->id], $lists['vat_subject_id']->modelKeys());
    }
}
