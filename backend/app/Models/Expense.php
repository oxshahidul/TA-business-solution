<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends TenantModel
{
    protected $table = 'expenses';

    use SoftDeletes;

}