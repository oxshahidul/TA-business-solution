<?php

namespace App\Models;

class SaleItem extends TenantModel
{
    protected $table = 'sale_items';

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }
}