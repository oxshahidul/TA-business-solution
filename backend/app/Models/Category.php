<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends TenantModel
{
    protected $table = 'categories';

    use SoftDeletes;

}