<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_required_domain_tables_exist(): void
    {
        $tables = [
            'tenants', 'plans', 'subscriptions', 'users', 'tenant_users', 'roles',
            'permissions', 'role_has_permissions', 'model_has_roles', 'audit_logs',
            'products', 'categories', 'sub_categories', 'units', 'warehouses',
            'customers', 'suppliers', 'couriers', 'payment_methods', 'expense_categories',
            'courier_categories', 'sales', 'sale_items', 'sale_payments',
            'sales_returns', 'sales_return_items', 'purchases', 'purchase_items',
            'purchase_payments', 'warehouse_transfers', 'warehouse_transfer_items',
            'stock_movements', 'stock_balances', 'stock_adjustments',
            'courier_shipments', 'courier_transactions', 'courier_collections',
            'accounts', 'journal_entries', 'journal_lines', 'fiscal_periods',
            'accounting_settings', 'customer_ledger', 'supplier_ledger',
            'courier_ledger', 'payment_transactions', 'expenses',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }
    }

    public function test_foreign_keys_and_tenant_indexes_are_present(): void
    {
        $fks = DB::select("SELECT COUNT(*) AS total FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL");
        $this->assertGreaterThan(30, (int) $fks[0]->total);

        $this->assertTrue($this->hasIndex('products', 'products_tenant_code_uq'));
        $this->assertTrue($this->hasIndex('stock_balances', 'stock_balances_tenant_wh_product_uq'));
        $this->assertTrue($this->hasIndex('journal_entries', 'journal_entries_tenant_entry_no_uq'));
    }

    public function test_money_columns_use_decimal_precision(): void
    {
        $column = DB::selectOne("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sales' AND COLUMN_NAME = 'total_amount'");
        $this->assertStringContainsString('decimal(18,4)', $column->COLUMN_TYPE);
    }

    private function hasIndex(string $table, string $index): bool
    {
        return collect(DB::select("SHOW INDEX FROM `{$table}`"))->contains('Key_name', $index);
    }
}
