<?php

namespace App\Models;

class SalesReturnItem extends TenantModel
{
    protected $table = 'sales_return_items';

    public function salesReturn()
    {
        return $this->belongsTo(SalesReturn::class, 'sales_return_id');
    }
}