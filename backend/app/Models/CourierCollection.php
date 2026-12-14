<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class CourierCollection extends TenantModel
{
    protected $table = 'courier_collections';

    use SoftDeletes;

}