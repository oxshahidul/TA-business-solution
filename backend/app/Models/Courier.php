<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Courier extends TenantModel
{
    protected $table = 'couriers';

    use SoftDeletes;

}