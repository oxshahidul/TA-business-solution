<?php

namespace App\Models;

class StockBalance extends TenantModel
{
    protected $table = 'stock_balances';

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }
}
