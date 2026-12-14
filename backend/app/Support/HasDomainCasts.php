<?php

namespace App\Support;

/**
 * Applies consistent casts for decimal, date and boolean columns across domain models.
 * Unknown attributes are ignored by Eloquent, so one shared list keeps models small.
 */
trait HasDomainCasts
{
    public function getCasts(): array
    {
        $casts = parent::getCasts();

        $decimals = [
            'price', 'amount', 'total_amount', 'subtotal', 'discount_amount', 'tax_amount',
            'due_amount', 'received_amount', 'paid_amount', 'courier_charge', 'cod_amount',
            'opening_balance', 'current_balance', 'credit_limit', 'quantity', 'unit_price',
            'line_total', 'unit_cost', 'cogs_amount', 'returned_quantity', 'total_quantity',
            'balance', 'debit', 'credit', 'average_cost', 'total_value', 'conversion_factor',
            'reorder_level', 'rate', 'tax_rate', 'total_debit', 'total_credit',
        ];

        foreach ($decimals as $column) {
            $casts[$column] = 'decimal:4';
        }

        $dates = [
            'sale_date', 'purchase_date', 'transfer_date', 'return_date', 'collection_date',
            'transaction_date', 'expense_date', 'entry_date', 'movement_date', 'payment_date',
            'start_date', 'end_date',
        ];

        foreach ($dates as $column) {
            $casts[$column] = 'date';
        }

        $datetimes = [
            'starts_at', 'ends_at', 'trial_ends_at', 'closed_at', 'posted_at',
            'last_login_at', 'joined_at', 'email_verified_at',
        ];

        foreach ($datetimes as $column) {
            $casts[$column] = 'datetime';
        }

        foreach (['settings', 'limits', 'old_values', 'new_values', 'response_body'] as $column) {
            $casts[$column] = 'array';
        }

        foreach ([
            'is_active', 'is_system', 'is_control', 'is_default', 'tax_enabled',
            'courier_enabled', 'show_tax', 'enabled', 'is_super_admin',
        ] as $column) {
            $casts[$column] = 'bool';
        }

        return $casts;
    }
}
