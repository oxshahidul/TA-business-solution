<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends TenantModel
{
    protected $table = 'suppliers';

    use SoftDeletes;

}