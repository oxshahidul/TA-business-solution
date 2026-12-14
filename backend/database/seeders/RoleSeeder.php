<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $all = Permission::where('guard_name', 'sanctum')->pluck('name')->all();

        $companyAdmin = Role::firstOrCreate(
            ['name' => 'company_admin', 'guard_name' => 'sanctum'],
            ['description' => 'Full access to a company workspace', 'is_system' => true]
        );
        $companyAdmin->syncPermissions(array_values(array_diff($all, ['platform.manage', 'stock.negative_override'])));

        $staffExcluded = [
            'sales.reverse', 'purchases.cancel', 'transfers.cancel', 'returns.cancel',
            'stock.negative_override', 'accounting.period_close', 'accounting.adjust',
            'users.delete', 'roles.manage', 'company_profile.manage', 'invoice_config.manage',
            'numbering.manage', 'tax.manage', 'platform.manage',
        ];

        $companyStaff = Role::firstOrCreate(
            ['name' => 'company_staff', 'guard_name' => 'sanctum'],
            ['description' => 'Configurable operational access', 'is_system' => true]
        );
        $companyStaff->syncPermissions(array_values(array_diff($all, $staffExcluded)));

        Role::firstOrCreate(
            ['name' => 'super_admin', 'guard_name' => 'sanctum'],
            ['description' => 'SaaS platform administrator', 'is_system' => true]
        )->syncPermissions($all);
    }
}
