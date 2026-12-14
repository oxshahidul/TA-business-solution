<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Account extends TenantModel
{
    use SoftDeletes;

    protected $table = 'accounts';

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function lines()
    {
        return $this->hasMany(JournalLine::class);
    }
}
