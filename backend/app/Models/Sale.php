<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends TenantModel
{
    use SoftDeletes;

    protected $table = 'sales';

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments()
    {
        return $this->hasMany(SalePayment::class);
    }

    public function shipments()
    {
        return $this->hasMany(CourierShipment::class);
    }

    public function courier()
    {
        return $this->belongsTo(Courier::class);
    }
}
