<?php

namespace App\Services;

use App\Models\AccountingSetting;
use App\Models\Account;
use App\Models\CompanyProfile;
use App\Models\CourierCategory;
use App\Models\ExpenseCategory;
use App\Models\FiscalPeriod;
use App\Models\InvoiceSetting;
use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Models\TaxSetting;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TenantProvisioningService
{
    private const CHART_OF_ACCOUNTS = [
        ['code' => '1000', 'name' => 'Cash', 'type' => 'asset', 'sub_type' => 'current_asset'],
        ['code' => '1010', 'name' => 'Bank', 'type' => 'asset', 'sub_type' => 'current_asset'],
        ['code' => '1100', 'name' => 'Accounts Receivable', 'type' => 'asset', 'sub_type' => 'receivable', 'control' => true],
        ['code' => '1200', 'name' => 'Inventory Control', 'type' => 'asset', 'sub_type' => 'inventory', 'control' => true],
        ['code' => '1205', 'name' => 'Courier Receivable', 'type' => 'asset', 'sub_type' => 'receivable', 'control' => true],
        ['code' => '2000', 'name' => 'Accounts Payable', 'type' => 'liability', 'sub_type' => 'payable', 'control' => true],
        ['code' => '2100', 'name' => 'VAT Payable', 'type' => 'liability', 'sub_type' => 'tax'],
        ['code' => '3000', 'name' => 'Opening Balance Equity', 'type' => 'equity', 'sub_type' => 'equity'],
        ['code' => '4000', 'name' => 'Sales Revenue', 'type' => 'revenue', 'sub_type' => 'sales'],
        ['code' => '4100', 'name' => 'Sales Returns', 'type' => 'revenue', 'sub_type' => 'contra_revenue'],
        ['code' => '5000', 'name' => 'Cost of Goods Sold', 'type' => 'cogs', 'sub_type' => 'cogs'],
        ['code' => '6000', 'name' => 'Courier Charges Expense', 'type' => 'expense', 'sub_type' => 'operating'],
        ['code' => '6100', 'name' => 'Operating Expenses', 'type' => 'expense', 'sub_type' => 'operating'],
        ['code' => '6200', 'name' => 'Inventory Adjustment', 'type' => 'expense', 'sub_type' => 'adjustment'],
    ];

    public function create(array $payload, User $owner): Tenant
    {
        return DB::transaction(function () use ($payload, $owner): Tenant {
            $plan = Plan::where('slug', $payload['plan_slug'] ?? 'starter')->first();

            $tenant = Tenant::create([
                'name' => $payload['name'],
                'slug' => $payload['slug'],
                'domain' => $payload['domain'] ?? null,
                'status' => $payload['status'] ?? 'trial',
                'plan_id' => $plan?->id,
                'currency' => 'BDT',
                'timezone' => 'Asia/Dhaka',
                'settings' => ['fiscal_year_start_month' => 7],
            ]);

            TenantUser::withoutGlobalScopes()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $owner->id,
                'status' => 'active',
                'joined_at' => now(),
            ]);

            app(TenantContext::class)->set($tenant->id);

            try {
                $this->seedForTenant($tenant);
            } finally {
                app(TenantContext::class)->forget();
            }

            return $tenant;
        });
    }

    public function seedForTenant(Tenant $tenant): void
    {
        app(TenantContext::class)->set($tenant->id);

        $accounts = [];
        foreach (self::CHART_OF_ACCOUNTS as $definition) {
            $account = Account::firstOrCreate(
                ['code' => $definition['code']],
                [
                    'name' => $definition['name'],
                    'type' => $definition['type'],
                    'sub_type' => $definition['sub_type'],
                    'is_system' => true,
                    'is_control' => $definition['control'] ?? false,
                    'is_active' => true,
                ]
            );
            $accounts[$definition['code']] = $account->id;
        }

        AccountingSetting::firstOrCreate([], [
            'valuation_method' => 'weighted_average',
            'tax_enabled' => false,
            'tax_rate' => 0,
            'decimal_precision' => 4,
            'fiscal_year_start_month' => 7,
            'cash_account_id' => $accounts['1000'],
            'bank_account_id' => $accounts['1010'],
            'ar_account_id' => $accounts['1100'],
            'inventory_account_id' => $accounts['1200'],
            'courier_receivable_account_id' => $accounts['1205'],
            'ap_account_id' => $accounts['2000'],
            'tax_account_id' => $accounts['2100'],
            'opening_equity_account_id' => $accounts['3000'],
            'sales_account_id' => $accounts['4000'],
            'sales_return_account_id' => $accounts['4100'],
            'cogs_account_id' => $accounts['5000'],
            'courier_charge_account_id' => $accounts['6000'],
            'expense_account_id' => $accounts['6100'],
            'adjustment_account_id' => $accounts['6200'],
        ]);

        $start = Carbon::create((int) date('Y'), 7, 1)->startOfDay();
        FiscalPeriod::firstOrCreate(
            ['start_date' => $start->toDateString(), 'end_date' => $start->copy()->addYear()->subDay()->toDateString()],
            ['name' => $start->format('Y').'-'.$start->copy()->addYear()->format('Y'), 'status' => 'open']
        );

        CompanyProfile::firstOrCreate([], [
            'legal_name' => $tenant->name,
            'trading_name' => $tenant->name,
            'currency' => 'BDT',
            'fiscal_year_start_month' => 7,
        ]);

        InvoiceSetting::firstOrCreate([], ['company_name' => $tenant->name, 'show_tax' => false]);
        TaxSetting::firstOrCreate([], ['enabled' => false, 'name' => 'VAT', 'rate' => 0]);

        foreach (['Piece' => 'PCS', 'Kilogram' => 'KG', 'Meter' => 'MTR', 'Liter' => 'LTR'] as $name => $code) {
            \App\Models\Unit::firstOrCreate(['code' => $code], [
                'name' => $name,
                'conversion_factor' => 1,
                'is_active' => true,
            ]);
        }

        foreach (['Cash' => 'cash', 'Bank' => 'bank', 'Mobile Banking' => 'mobile'] as $name => $type) {
            PaymentMethod::firstOrCreate(['code' => strtoupper(substr($type, 0, 3))], [
                'name' => $name,
                'type' => $type,
                'is_active' => true,
            ]);
        }

        foreach (['COD Collection', 'Courier Charge', 'Settlement'] as $name) {
            CourierCategory::firstOrCreate(['code' => strtoupper(str_replace(' ', '_', $name))], [
                'name' => $name,
                'is_active' => true,
            ]);
        }

        foreach (['Office Expense', 'Transport', 'Utilities', 'Miscellaneous'] as $name) {
            ExpenseCategory::firstOrCreate(['code' => strtoupper(str_replace(' ', '_', $name))], [
                'name' => $name,
                'is_active' => true,
            ]);
        }

        Warehouse::firstOrCreate(['code' => 'MAIN'], [
            'name' => 'Main Warehouse',
            'is_default' => true,
            'is_active' => true,
        ]);

        app(NumberingService::class)->seedDefaults();
    }
}
