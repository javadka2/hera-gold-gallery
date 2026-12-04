<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $table = config('permission.table_names');
        $names = ['gold.pieces.*', 'gold.sales.*', 'gold.settings.*', 'gold.followups.*'];
        foreach ($names as $name) {
            DB::table($table['permissions'])->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                ['updated_at' => now(), 'created_at' => now()]
            );
        }
        $roles = DB::table($table['roles'])->where('guard_name', 'web')
            ->whereIn('name', ['Super-Admin', __('Admin')])->pluck('id');
        $permissionIds = DB::table($table['permissions'])->where('guard_name', 'web')
            ->whereIn('name', $names)->pluck('id');
        $permKey = config('permission.column_names.permission_pivot_key') ?? 'permission_id';
        $roleKey = config('permission.column_names.role_pivot_key') ?? 'role_id';
        foreach ($roles as $roleId) {
            foreach ($permissionIds as $permissionId) {
                DB::table($table['role_has_permissions'])->insertOrIgnore([
                    $permKey => $permissionId, $roleKey => $roleId,
                ]);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Preserve permissions/assignments that may have been customized after deployment.
    }
};
