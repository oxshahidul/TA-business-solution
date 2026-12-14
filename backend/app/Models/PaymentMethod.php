<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentMethod extends TenantModel
{
    protected $table = 'payment_methods';

    use SoftDeletes;

}