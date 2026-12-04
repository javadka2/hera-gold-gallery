<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->boolean('is_customer')->default(true)->after('type');
            $table->boolean('is_supplier')->default(false)->after('is_customer');
            $table->index(['company_id', 'is_customer']);
            $table->index(['company_id', 'is_supplier']);
        });

        DB::table('customers')->update(['is_customer' => true, 'is_supplier' => false]);
        $supplierIds = DB::table('invoices')->whereIn('invoice_type', [1, 3])->pluck('customer_id')
            ->merge(DB::table('gold_pieces')->whereNotNull('supplier_customer_id')->pluck('supplier_customer_id'))
            ->filter()->unique()->values();
        $customerIds = DB::table('invoices')->whereIn('invoice_type', [2, 4])->pluck('customer_id')
            ->merge(DB::table('gold_deals')->pluck('customer_id'))
            ->merge(DB::table('gold_weight_ledger_entries')->pluck('customer_id'))
            ->filter()->unique()->values();

        if ($supplierIds->isNotEmpty()) {
            DB::table('customers')->whereIn('id', $supplierIds)->update(['is_supplier' => true]);
            $supplierOnlyIds = $supplierIds->diff($customerIds)->values();
            if ($supplierOnlyIds->isNotEmpty()) {
                DB::table('customers')->whereIn('id', $supplierOnlyIds)->update(['is_customer' => false]);
            }
        }

        $tables = config('permission.table_names');
        $names = ['suppliers.index', 'suppliers.create', 'suppliers.store', 'suppliers.edit', 'suppliers.update'];
        foreach ($names as $name) {
            DB::table($tables['permissions'])->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                ['updated_at' => now(), 'created_at' => now()]
            );
        }
        $permissionKey = config('permission.column_names.permission_pivot_key') ?? 'permission_id';
        $roleKey = config('permission.column_names.role_pivot_key') ?? 'role_id';
        $customerIndexId = DB::table($tables['permissions'])->where('guard_name', 'web')
            ->where('name', 'customers.index')->value('id');
        $roleIds = $customerIndexId
            ? DB::table($tables['role_has_permissions'])->where($permissionKey, $customerIndexId)->pluck($roleKey)
            : collect();
        $permissionIds = DB::table($tables['permissions'])->where('guard_name', 'web')->whereIn('name', $names)->pluck('id');
        foreach ($roleIds as $roleId) {
            foreach ($permissionIds as $permissionId) {
                DB::table($tables['role_has_permissions'])->insertOrIgnore([
                    $permissionKey => $permissionId, $roleKey => $roleId,
                ]);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropIndex(['company_id', 'is_customer']);
            $table->dropIndex(['company_id', 'is_supplier']);
            $table->dropColumn(['is_customer', 'is_supplier']);
        });
    }
};
