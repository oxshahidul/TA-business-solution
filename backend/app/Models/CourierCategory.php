<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class CourierCategory extends TenantModel
{
    protected $table = 'courier_categories';

    use SoftDeletes;

}