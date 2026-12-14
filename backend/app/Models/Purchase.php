<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Purchase extends TenantModel
{
    use SoftDeletes;

    protected $table = 'purchases';

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function payments()
    {
        return $this->hasMany(PurchasePayment::class);
    }
}
