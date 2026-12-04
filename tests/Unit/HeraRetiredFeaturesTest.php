<?php

namespace Tests\Unit;

use App\Support\HeraRetiredFeatures;
use PHPUnit\Framework\TestCase;

class HeraRetiredFeaturesTest extends TestCase
{
    public function test_retired_features_are_denied(): void
    {
        foreach (['hr.employees.index', 'attendance.work-shifts.store', 'salary.payrolls.index', 'employee-portal.dashboard', 'api.employees.store', 'api.attendance-logs.index', 'api-tokens.store', 'register', 'verification.verify', 'users.create', 'users.impersonate', 'companies.store', 'warehouses.transfer.store', 'reports.company-overview.refresh-database'] as $name) {
            self::assertTrue(HeraRetiredFeatures::denied($name), $name);
        }
    }

    public function test_retained_features_are_not_denied(): void
    {
        foreach (['login', 'password.reset', 'gold.pieces.index', 'invoices.store', 'documents.store', 'customers.index', 'warehouses.index', 'companies.close-fiscal-year', 'backups.export', 'api.documents.store'] as $name) {
            self::assertFalse(HeraRetiredFeatures::denied($name), $name);
        }
        self::assertFalse(HeraRetiredFeatures::demoEmail('admin@example.com'));
        self::assertTrue(HeraRetiredFeatures::demoEmail('Warehousekeeper@example.com'));
    }
}
