<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class SalesReturn extends TenantModel
{
    protected $table = 'sales_returns';

    use SoftDeletes;

}