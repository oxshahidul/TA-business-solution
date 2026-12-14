<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Courier;
use App\Models\CourierCategory;
use App\Models\Customer;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\SubCategory;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;

/**
 * Declarative metadata for Admin Setup master-data resources.
 */
class MasterDataRegistry
{
    public static function all(): array
    {
        return [
            'products' => [
                'model' => Product::class,
                'code_prefix' => 'PRD',
                'label' => 'Product',
                'fields' => ['name', 'code', 'category_id', 'sub_category_id', 'unit_id', 'image_path', 'remarks', 'reorder_level', 'is_active'],
                'rules' => [
                    'name' => ['required', 'string', 'max:150'],
                    'category_id' => ['nullable', 'exists:categories,id'],
                    'sub_category_id' => ['nullable', 'exists:sub_categories,id'],
                    'unit_id' => ['nullable', 'exists:units,id'],
                    'image' => ['nullable', 'image', 'max:2048'],
                    'remarks' => ['nullable', 'string', 'max:1000'],
                    'reorder_level' => ['nullable', 'numeric', 'min:0'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'search' => ['name', 'code'],
            ],
            'customers' => [
                'model' => Customer::class,
                'code_prefix' => 'CUS',
                'label' => 'Customer',
                'fields' => ['name', 'code', 'mobile', 'email', 'address', 'opening_balance', 'current_balance', 'credit_limit', 'remarks', 'is_active'],
                'rules' => [
                    'name' => ['required', 'string', 'max:150'],
                    'mobile' => ['nullable', 'string', 'max:32'],
                    'email' => ['nullable', 'email', 'max:150'],
                    'address' => ['nullable', 'string', 'max:500'],
                    'opening_balance' => ['nullable', 'numeric'],
                    'credit_limit' => ['nullable', 'numeric', 'min:0'],
                    'remarks' => ['nullable', 'string', 'max:1000'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'search' => ['name', 'code', 'mobile', 'email'],
            ],
            'categories' => [
                'model' => Category::class,
                'code_prefix' => 'CAT',
                'label' => 'Category',
                'fields' => ['name', 'code', 'description', 'is_active'],
                'rules' => [
                    'name' => ['required', 'string', 'max:150'],
                    'description' => ['nullable', 'string', 'max:500'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'search' => ['name', 'code'],
            ],
            'sub-categories' => [
                'model' => SubCategory::class,
                'code_prefix' => 'SCA',
                'label' => 'Subcategory',
                'fields' => ['name', 'code', 'category_id', 'description', 'is_active'],
                'rules' => [
                    'name' => ['required', 'string', 'max:150'],
                    'category_id' => ['required', 'exists:categories,id'],
                    'description' => ['nullable', 'string', 'max:500'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'search' => ['name', 'code'],
            ],
            'units' => [
                'model' => Unit::class,
                'code_prefix' => 'UNT',
                'label' => 'Unit',
                'fields' => ['name', 'code', 'base_unit_id', 'conversion_factor', 'is_active'],
                'rules' => [
                    'name' => ['required', 'string', 'max:100'],
                    'base_unit_id' => ['nullable', 'exists:units,id'],
                    'conversion_factor' => ['nullable', 'numeric', 'min:0'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'search' => ['name', 'code'],
            ],
            'warehouses' => [
                'model' => Warehouse::class,
                'code_prefix' => 'WH',
                'label' => 'Warehouse',
                'fields' => ['name', 'code', 'address', 'phone', 'is_default', 'is_active'],
                'rules' => [
                    'name' => ['required', 'string', 'max:150'],
                    'address' => ['nullable', 'string', 'max:500'],
                    'phone' => ['nullable', 'string', 'max:32'],
                    'is_default' => ['nullable', 'boolean'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'search' => ['name', 'code'],
            ],
            'suppliers' => [
                'model' => Supplier::class,
                'code_prefix' => 'SUP',
                'label' => 'Supplier',
                'fields' => ['name', 'code', 'mobile', 'email', 'address', 'opening_balance', 'current_balance', 'is_active'],
                'rules' => [
                    'name' => ['required', 'string', 'max:150'],
                    'mobile' => ['nullable', 'string', 'max:32'],
                    'email' => ['nullable', 'email', 'max:150'],
                    'address' => ['nullable', 'string', 'max:500'],
                    'opening_balance' => ['nullable', 'numeric'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'search' => ['name', 'code', 'mobile'],
            ],
            'couriers' => [
                'model' => Courier::class,
                'code_prefix' => 'CR',
                'label' => 'Courier',
                'fields' => ['name', 'code', 'mobile', 'email', 'address', 'opening_balance', 'current_balance', 'is_active'],
                'rules' => [
                    'name' => ['required', 'string', 'max:150'],
                    'mobile' => ['nullable', 'string', 'max:32'],
                    'email' => ['nullable', 'email', 'max:150'],
                    'address' => ['nullable', 'string', 'max:500'],
                    'opening_balance' => ['nullable', 'numeric'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'search' => ['name', 'code', 'mobile'],
            ],
            'payment-methods' => [
                'model' => PaymentMethod::class,
                'code_prefix' => 'PM',
                'label' => 'Payment Method',
                'fields' => ['name', 'code', 'type', 'account_reference', 'is_active'],
                'rules' => [
                    'name' => ['required', 'string', 'max:100'],
                    'type' => ['required', 'in:cash,bank,mobile,other'],
                    'account_reference' => ['nullable', 'string', 'max:150'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'search' => ['name', 'code'],
            ],
            'expense-categories' => [
                'model' => ExpenseCategory::class,
                'code_prefix' => 'EXP',
                'label' => 'Expense Category',
                'fields' => ['name', 'code', 'description', 'is_active'],
                'rules' => [
                    'name' => ['required', 'string', 'max:150'],
                    'description' => ['nullable', 'string', 'max:500'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'search' => ['name', 'code'],
            ],
            'courier-categories' => [
                'model' => CourierCategory::class,
                'code_prefix' => 'CC',
                'label' => 'Courier Category',
                'fields' => ['name', 'code', 'description', 'is_active'],
                'rules' => [
                    'name' => ['required', 'string', 'max:150'],
                    'description' => ['nullable', 'string', 'max:500'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'search' => ['name', 'code'],
            ],
        ];
    }

    public static function get(string $resource): array
    {
        $resources = self::all();

        if (! isset($resources[$resource])) {
            abort(404, "Unknown master-data resource: {$resource}");
        }

        return $resources[$resource];
    }
}
