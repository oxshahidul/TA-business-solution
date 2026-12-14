<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends TenantModel
{
    protected $table = 'customers';

    use SoftDeletes;

}