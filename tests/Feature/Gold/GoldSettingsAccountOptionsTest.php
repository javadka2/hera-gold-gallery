<?php

namespace Tests\Feature\Gold;

use App\Enums\SubjectType;
use App\Http\Controllers\Gold\GoldSettingsController;
use App\Models\Company;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    private function createSubject(string $code, SubjectType $type, ?Company $company = null): Subject
    {
        return Subject::create([
            'company_id' => ($company ?? $this->company)->id,
            'name' => 'Account '.$code,
            'code' => $code,
            'parent_id' => null,
            'type' => $type,
        ]);
    }

    public function test_gold_settings_provides_only_accounts_with_compatible_nature_for_each_mapping(): void
    {
        $debtor = $this->createSubject('101', SubjectType::DEBTOR);
        $creditor = $this->createSubject('102', SubjectType::CREDITOR);
        $both = $this->createSubject('103', SubjectType::BOTH);

        $otherCompany = Company::factory()->create(['fiscal_year' => 1406]);
        $otherYearCreditor = $this->createSubject('104', SubjectType::CREDITOR, $otherCompany);

        $view = app(GoldSettingsController::class)->index();
        $data = $view->getData();

        $this->assertSame([$creditor->id, $both->id], $data['salesSubjects']->modelKeys());
        $this->assertSame([$debtor->id, $both->id], $data['inventorySubjects']->modelKeys());
        $this->assertSame([$debtor->id, $both->id], $data['cogsSubjects']->modelKeys());
        $this->assertSame([$creditor->id, $both->id], $data['vatSubjects']->modelKeys());

        $this->assertNotContains($otherYearCreditor->id, $data['salesSubjects']->modelKeys());
        $this->assertNotContains($otherYearCreditor->id, $data['vatSubjects']->modelKeys());
    }
}
