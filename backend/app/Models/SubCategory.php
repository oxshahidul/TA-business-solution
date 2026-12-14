<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class SubCategory extends TenantModel
{
    protected $table = 'sub_categories';

    use SoftDeletes;

}