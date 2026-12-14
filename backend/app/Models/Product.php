<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends TenantModel
{
    protected $table = 'products';

    use SoftDeletes;

}