<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerDueCollection extends TenantModel
{
    use SoftDeletes;

    protected $table = 'customer_due_collections';

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }
}
