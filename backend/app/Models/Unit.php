<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends TenantModel
{
    protected $table = 'units';

    use SoftDeletes;

}