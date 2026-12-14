<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            'dashboard' => ['view'],
            'sales' => ['view', 'create', 'edit', 'print', 'reverse', 'collect_due'],
            'due_collections' => ['view', 'create', 'edit', 'print'],
            'courier_collections' => ['view', 'create', 'edit', 'print'],
            'purchases' => ['view', 'create', 'edit', 'cancel', 'print'],
            'transfers' => ['view', 'create', 'edit', 'cancel'],
            'returns' => ['view', 'create', 'edit', 'cancel', 'print'],
            'products' => ['view', 'create', 'edit', 'delete'],
            'categories' => ['view', 'create', 'edit', 'delete'],
            'sub_categories' => ['view', 'create', 'edit', 'delete'],
            'units' => ['view', 'create', 'edit', 'delete'],
            'warehouses' => ['view', 'create', 'edit', 'delete'],
            'customers' => ['view', 'create', 'edit', 'delete'],
            'suppliers' => ['view', 'create', 'edit', 'delete'],
            'couriers' => ['view', 'create', 'edit', 'delete'],
            'payment_methods' => ['view', 'create', 'edit', 'delete'],
            'expense_categories' => ['view', 'create', 'edit', 'delete'],
            'courier_categories' => ['view', 'create', 'edit', 'delete'],
            'users' => ['view', 'create', 'edit', 'delete'],
            'roles' => ['view', 'manage'],
            'company_profile' => ['view', 'manage'],
            'invoice_config' => ['view', 'manage'],
            'numbering' => ['view', 'manage'],
            'tax' => ['view', 'manage'],
            'accounting' => ['view', 'period_close', 'adjust'],
            'stock' => ['view', 'adjust', 'negative_override'],
            'reports' => [
                'transfer_statement.view', 'customer_ledger.view', 'stock_statement.view',
                'stock_valuation.view', 'sales_statement.view', 'product_sales.view',
                'profit_statement.view', 'customer_dues.view', 'courier_dues.view',
                'purchase_statement.view',
            ],
            'platform' => ['manage'],
        ];

        foreach ($groups as $module => $actions) {
            foreach ($actions as $action) {
                $slug = $module.'.'.$action;

                Permission::firstOrCreate(
                    ['name' => $slug, 'guard_name' => 'sanctum'],
                    ['module' => $module, 'description' => ucfirst(str_replace('_', ' ', $slug))]
                );
            }
        }
    }
}
