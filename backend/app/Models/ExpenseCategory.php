<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseCategory extends TenantModel
{
    protected $table = 'expense_categories';

    use SoftDeletes;

}