<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app(PermissionRegistrar::class)->forgetCachedPermissions(); 

        // Create permissions
        Permission::firstOrCreate(['name' => 'edit articles']);
        Permission::firstOrCreate(['name' => 'delete articles']);
        Permission::firstOrCreate(['name' => 'publish articles']);
        Permission::firstOrCreate(['name' => 'unpublish articles']);

        $tableNames = config('permission.table_names');

        // Create roles
        $writerRole      = Role::firstOrCreate(['name' => 'writer', 'guard_name' => 'web']);
        $adminRole       = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $userRole        = Role::firstOrCreate(['name' => 'utilisateur', 'guard_name' => 'web']);
        $accountantRole  = Role::firstOrCreate(['name' => 'comptable', 'guard_name' => 'web']);
        $commercialRole        = Role::firstOrCreate(['name' => 'commercial', 'guard_name' => 'web']);
        $rhRole                = Role::firstOrCreate(['name' => 'rh', 'guard_name' => 'web']);
        $achatRole             = Role::firstOrCreate(['name' => 'achat', 'guard_name' => 'web']);
        $recouvrementRole      = Role::firstOrCreate(['name' => 'recouvrement facturation', 'guard_name' => 'web']);
        $marketingRole         = Role::firstOrCreate(['name' => 'marketing', 'guard_name' => 'web']);
        $assistanteCommRole    = Role::firstOrCreate(['name' => 'assistante commerciale', 'guard_name' => 'web']);
        $financierRole         = Role::firstOrCreate(['name' => 'financier', 'guard_name' => 'web']);
        $assistanteRole        = Role::firstOrCreate(['name' => 'assistante', 'guard_name' => 'web']);
        $demoRole              = Role::firstOrCreate(['name' => 'demo', 'guard_name' => 'web']);
        $fournisseurRole       = Role::firstOrCreate(['name' => 'fournisseur', 'guard_name' => 'web']);
        $commerciauxRole       = Role::firstOrCreate(['name' => 'commerciaux', 'guard_name' => 'web']);

        // Manually attach permissions to roles via pivot table to avoid
        // conflicts with the legacy `permissions` column on the roles table.
        $writerPermissionIds = Permission::whereIn('name', ['edit articles', 'delete articles'])
            ->pluck('id');

        foreach ($writerPermissionIds as $permissionId) {
            DB::table($tableNames['role_has_permissions'])->updateOrInsert(
                ['permission_id' => $permissionId, 'role_id' => $writerRole->id],
                []
            );
        }

        // Simple user: limited permissions
        $userPermissionIds = Permission::whereIn('name', ['edit articles'])
            ->pluck('id');

        foreach ($userPermissionIds as $permissionId) {
            DB::table($tableNames['role_has_permissions'])->updateOrInsert(
                ['permission_id' => $permissionId, 'role_id' => $userRole->id],
                []
            );
        }

        // Accountant: broader article management
        $accountantPermissionIds = Permission::whereIn('name', ['edit articles', 'delete articles'])
            ->pluck('id');

        foreach ($accountantPermissionIds as $permissionId) {
            DB::table($tableNames['role_has_permissions'])->updateOrInsert(
                ['permission_id' => $permissionId, 'role_id' => $accountantRole->id],
                []
            );
        }

        // Basic permissions: everyone (non-admin) can at least edit articles
        $basicPermissionIds = Permission::whereIn('name', ['edit articles'])
            ->pluck('id');

        $businessRoles = [
            $commercialRole,
            $rhRole,
            $achatRole,
            $recouvrementRole,
            $marketingRole,
            $assistanteCommRole,
            $financierRole,
            $assistanteRole,
            $demoRole,
            $fournisseurRole,
            $commerciauxRole,
        ];

        foreach ($businessRoles as $role) {
            foreach ($basicPermissionIds as $permissionId) {
                DB::table($tableNames['role_has_permissions'])->updateOrInsert(
                    ['permission_id' => $permissionId, 'role_id' => $role->id],
                    []
                );
            }
        }

        // Admin: all permissions
        $allPermissionIds = Permission::pluck('id');
        foreach ($allPermissionIds as $permissionId) {
            DB::table($tableNames['role_has_permissions'])->updateOrInsert(
                ['permission_id' => $permissionId, 'role_id' => $adminRole->id],
                []
            );
        }

        // Assign admin role to first user (if exists)
        $user = User::first();
        if ($user) {
            $user->assignRole('admin');
        }
    }
}

