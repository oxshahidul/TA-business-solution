<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class StockAdjustment extends TenantModel
{
    protected $table = 'stock_adjustments';

    use SoftDeletes;

}