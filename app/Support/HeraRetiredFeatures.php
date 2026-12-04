<?php

namespace App\Support;

final class HeraRetiredFeatures
{
    public const DEMO_EMAILS = [
        'accountant@example.com', 'seller@example.com', 'warehousekeeper@example.com',
        'seller-warehousekeeper@example.com', 'accountant-seller-warehousekeeper@example.com', 'employee@example.com',
    ];

    public static function demoEmail(?string $email): bool
    {
        return in_array(strtolower(trim($email ?? '')), self::DEMO_EMAILS, true);
    }

    public static function denied(string $name): bool
    {
        foreach (['hr.', 'attendance.', 'salary.', 'employee-portal.', 'api-tokens.', 'api.employees.', 'api.attendance-logs.', 'verification.', 'registered-user.'] as $prefix) {
            if (str_starts_with($name, $prefix)) {
                return true;
            }
        }
        return in_array($name, [
            'register', 'register.email', 'users.create', 'users.store', 'users.verify',
            'users.create-employee', 'users.impersonate', 'companies.create', 'companies.store',
            'companies.destroy', 'warehouses.create', 'warehouses.store', 'warehouses.destroy',
            'warehouses.transfer', 'warehouses.transfer.store', 'warehouses.transfer-history',
            'warehouses.search-products', 'reports.company-overview.seed-demo-data',
            'reports.company-overview.refresh-database',
        ], true);
    }
}
