<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends TenantModel
{
    protected $table = 'warehouses';

    use SoftDeletes;

}